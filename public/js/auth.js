const AUTH_STORAGE_KEY = 'auth_token';
const REFRESH_STORAGE_KEY = 'refresh_token';
const AUTH_COOKIE_NAME = 'auth_token';

function setCookie(name, value, days = 30) {
    const expires = new Date(Date.now() + days * 24 * 60 * 60 * 1000).toUTCString();
    document.cookie = `${name}=${value}; expires=${expires}; path=/; SameSite=Strict`;
}

function deleteCookie(name) {
    document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/`;
}

export function bufferToBase64Url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.length; i++) {
        binary += String.fromCharCode(bytes[i]);
    }
    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

export function base64UrlToBuffer(base64url) {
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

export async function registerPasskey(email, displayName) {
    const optionsResponse = await fetch('/api/auth/register/options', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, displayName }),
    });

    if (!optionsResponse.ok) {
        const error = await optionsResponse.json();
        throw new Error(error.error?.message || 'Failed to get registration options');
    }

    const { data: options } = await optionsResponse.json();

    const publicKeyOptions = {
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

    let credential;
    try {
        credential = await navigator.credentials.create({ publicKey: publicKeyOptions });
    } catch (err) {
        throw new Error('Passkey creation failed: ' + err.message);
    }

    const attestationResponse = {
        id: credential.id,
        rawId: bufferToBase64Url(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: bufferToBase64Url(credential.response.clientDataJSON),
            attestationObject: bufferToBase64Url(credential.response.attestationObject),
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
    setCookie(AUTH_COOKIE_NAME, tokens.token);

    return tokens;
}

export async function loginWithPasskey() {
    const optionsResponse = await fetch('/api/auth/login/options', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
    });

    if (!optionsResponse.ok) {
        const error = await optionsResponse.json();
        throw new Error(error.error?.message || 'Failed to get login options');
    }

    const { data: options } = await optionsResponse.json();

    const publicKeyOptions = {
        challenge: base64UrlToBuffer(options.challenge),
        timeout: options.timeout,
        rpId: options.rpId,
        userVerification: options.userVerification,
    };

    let credential;
    try {
        credential = await navigator.credentials.get({ publicKey: publicKeyOptions });
    } catch (err) {
        throw new Error('Passkey authentication failed: ' + err.message);
    }

    const assertionResponse = {
        id: credential.id,
        rawId: bufferToBase64Url(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: bufferToBase64Url(credential.response.clientDataJSON),
            authenticatorData: bufferToBase64Url(credential.response.authenticatorData),
            signature: bufferToBase64Url(credential.response.signature),
            userHandle: credential.response.userHandle
                ? bufferToBase64Url(credential.response.userHandle)
                : null,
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
    setCookie(AUTH_COOKIE_NAME, tokens.token);

    return tokens;
}

export async function authFetch(url, options = {}) {
    const token = localStorage.getItem(AUTH_STORAGE_KEY);

    const headers = {
        ...options.headers,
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

export async function refreshToken() {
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
            deleteCookie(AUTH_COOKIE_NAME);
            return false;
        }

        const data = await response.json();
        localStorage.setItem(AUTH_STORAGE_KEY, data.token);
        setCookie(AUTH_COOKIE_NAME, data.token);
        if (data.refresh_token) {
            localStorage.setItem(REFRESH_STORAGE_KEY, data.refresh_token);
        }

        return true;
    } catch {
        localStorage.removeItem(AUTH_STORAGE_KEY);
        localStorage.removeItem(REFRESH_STORAGE_KEY);
        deleteCookie(AUTH_COOKIE_NAME);
        return false;
    }
}

export function logout() {
    localStorage.removeItem(AUTH_STORAGE_KEY);
    localStorage.removeItem(REFRESH_STORAGE_KEY);
    deleteCookie(AUTH_COOKIE_NAME);
}

export function isAuthenticated() {
    return localStorage.getItem(AUTH_STORAGE_KEY) !== null;
}

export function getToken() {
    return localStorage.getItem(AUTH_STORAGE_KEY);
}
