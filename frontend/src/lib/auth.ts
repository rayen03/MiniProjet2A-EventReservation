const AUTH_STORAGE_KEY = 'auth_token';
const REFRESH_STORAGE_KEY = 'refresh_token';

interface AuthTokens {
  token: string;
  refresh_token: string;
}

function bufferToBase64Url(buffer: ArrayBuffer): string {
  const bytes = new Uint8Array(buffer);
  let binary = '';
  for (let i = 0; i < bytes.length; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function base64UrlToBuffer(base64url: string): ArrayBuffer {
  let base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
  while (base64.length % 4 !== 0) {
    base64 += '=';
  }
  const binary = atob(base64);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) {
    bytes[i] = binary.charCodeAt(i);
  }
  return bytes.buffer;
}

export async function registerPasskey(
  email: string,
  displayName?: string
): Promise<AuthTokens> {
  const optionsResponse = await fetch('/api/auth/register/options', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, displayName }),
  });

  if (!optionsResponse.ok) {
    const error = await optionsResponse.json();
    const status = optionsResponse.status;
    throw new Error(`${status}: ${error.error?.message || 'Failed to get registration options'}`);
  }

  const { data: options } = await optionsResponse.json();

  const publicKeyOptions: PublicKeyCredentialCreationOptions = {
    challenge: base64UrlToBuffer(options.challenge),
    rp: options.rp,
    user: {
      id: base64UrlToBuffer(options.user.id),
      name: options.user.name,
      displayName: options.user.displayName,
    },
    pubKeyCredParams: options.pubKeyCredParams,
    timeout: options.timeout,
    attestation: options.attestation,
    authenticatorSelection: options.authenticatorSelection,
  };

  let credential: PublicKeyCredential;
  try {
    const result = await navigator.credentials.create({ publicKey: publicKeyOptions });
    if (!result) {
      throw new Error('Passkey creation cancelled');
    }
    credential = result as PublicKeyCredential;
  } catch (err) {
    throw new Error('Passkey creation failed: ' + (err instanceof Error ? err.message : 'Unknown error'));
  }

  const response = credential.response as AuthenticatorAttestationResponse;
  const attestationResponse = {
    id: credential.id,
    rawId: bufferToBase64Url(credential.rawId),
    type: credential.type,
    response: {
      clientDataJSON: bufferToBase64Url(response.clientDataJSON),
      attestationObject: bufferToBase64Url(response.attestationObject),
    },
  };

  const verifyResponse = await fetch('/api/auth/register/verify', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(attestationResponse),
  });

  if (!verifyResponse.ok) {
    const error = await verifyResponse.json();
    throw new Error(error.error?.message || 'Registration verification failed');
  }

  const { data: tokens } = await verifyResponse.json();
  localStorage.setItem(AUTH_STORAGE_KEY, tokens.token);
  localStorage.setItem(REFRESH_STORAGE_KEY, tokens.refresh_token);

  return tokens;
}

export async function loginWithPasskey(): Promise<AuthTokens> {
  const optionsResponse = await fetch('/api/auth/login/options', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
  });

  if (!optionsResponse.ok) {
    const error = await optionsResponse.json();
    const status = optionsResponse.status;
    throw new Error(`${status}: ${error.error?.message || 'Failed to get login options'}`);
  }

  const { data: options } = await optionsResponse.json();

  const publicKeyOptions: PublicKeyCredentialRequestOptions = {
    challenge: base64UrlToBuffer(options.challenge),
    timeout: options.timeout,
    rpId: options.rpId,
    userVerification: options.userVerification,
  };

  let credential: PublicKeyCredential;
  try {
    const result = await navigator.credentials.get({ publicKey: publicKeyOptions });
    if (!result) {
      throw new Error('Passkey authentication cancelled');
    }
    credential = result as PublicKeyCredential;
  } catch (err) {
    throw new Error('Passkey authentication failed: ' + (err instanceof Error ? err.message : 'Unknown error'));
  }

  const response = credential.response as AuthenticatorAssertionResponse;
  const assertionResponse = {
    id: credential.id,
    rawId: bufferToBase64Url(credential.rawId),
    type: credential.type,
    response: {
      clientDataJSON: bufferToBase64Url(response.clientDataJSON),
      authenticatorData: bufferToBase64Url(response.authenticatorData),
      signature: bufferToBase64Url(response.signature),
      userHandle: response.userHandle ? bufferToBase64Url(response.userHandle) : null,
    },
  };

  const verifyResponse = await fetch('/api/auth/login/verify', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(assertionResponse),
  });

  if (!verifyResponse.ok) {
    const error = await verifyResponse.json();
    throw new Error(error.error?.message || 'Login verification failed');
  }

  const { data: tokens } = await verifyResponse.json();
  localStorage.setItem(AUTH_STORAGE_KEY, tokens.token);
  localStorage.setItem(REFRESH_STORAGE_KEY, tokens.refresh_token);

  return tokens;
}

async function refreshToken(): Promise<boolean> {
  const refresh = localStorage.getItem(REFRESH_STORAGE_KEY);
  if (!refresh) {
    return false;
  }

  try {
    const response = await fetch('/api/token/refresh', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ refresh_token: refresh }),
    });

    if (!response.ok) {
      localStorage.removeItem(AUTH_STORAGE_KEY);
      localStorage.removeItem(REFRESH_STORAGE_KEY);
      return false;
    }

    const data = await response.json();
    localStorage.setItem(AUTH_STORAGE_KEY, data.token);
    if (data.refresh_token) {
      localStorage.setItem(REFRESH_STORAGE_KEY, data.refresh_token);
    }

    return true;
  } catch {
    localStorage.removeItem(AUTH_STORAGE_KEY);
    localStorage.removeItem(REFRESH_STORAGE_KEY);
    return false;
  }
}

export async function authFetch(url: string, options: RequestInit = {}): Promise<Response> {
  const token = localStorage.getItem(AUTH_STORAGE_KEY);

  const headers: Record<string, string> = {
    ...(options.headers as Record<string, string>),
  };

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  let response = await fetch(url, { ...options, headers });

  if (response.status === 401 && token) {
    const refreshed = await refreshToken();
    if (refreshed) {
      headers['Authorization'] = `Bearer ${localStorage.getItem(AUTH_STORAGE_KEY)}`;
      response = await fetch(url, { ...options, headers });
    }
  }

  return response;
}

export function logout(): void {
  localStorage.removeItem(AUTH_STORAGE_KEY);
  localStorage.removeItem(REFRESH_STORAGE_KEY);
}

export function isAuthenticated(): boolean {
  return localStorage.getItem(AUTH_STORAGE_KEY) !== null;
}

export function getToken(): string | null {
  return localStorage.getItem(AUTH_STORAGE_KEY);
}
