import { useState } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { useToast } from '../components/Toast';

type AuthMode = 'login' | 'register';

export function AuthPage() {
  const [mode, setMode] = useState<AuthMode>('login');
  const [email, setEmail] = useState('');
  const [displayName, setDisplayName] = useState('');
  const [loading, setLoading] = useState(false);
  const [rateLimited, setRateLimited] = useState(false);

  const { login, register, isAuthenticated } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();
  const location = useLocation();

  const from = (location.state as { from?: Location })?.from?.pathname || '/app/dashboard';

  // Redirect if already authenticated
  if (isAuthenticated) {
    navigate(from, { replace: true });
    return null;
  }

  // Check WebAuthn support
  const isWebAuthnSupported = typeof window !== 'undefined' && !!window.PublicKeyCredential;

  const handleLogin = async () => {
    if (rateLimited) return;
    setLoading(true);

    try {
      await login();
      showToast('Welcome back!', 'success');
      navigate(from, { replace: true });
    } catch (error) {
      if (error instanceof Error) {
        if (error.message.includes('429') || error.message.includes('rate')) {
          setRateLimited(true);
          showToast('Too many attempts. Please wait before trying again.', 'error');
          setTimeout(() => setRateLimited(false), 10000);
        } else if (error.message.includes('cancelled') || error.message.includes('timeout')) {
          showToast('Passkey operation was cancelled or timed out', 'error');
        } else {
          showToast(error.message, 'error');
        }
      }
    } finally {
      setLoading(false);
    }
  };

  const handleRegister = async (e: React.FormEvent) => {
    e.preventDefault();
    if (rateLimited) return;
    setLoading(true);

    try {
      await register(email, displayName || undefined);
      showToast('Account created successfully!', 'success');
      navigate(from, { replace: true });
    } catch (error) {
      if (error instanceof Error) {
        if (error.message.includes('409') || error.message.includes('already exists')) {
          showToast('An account with this email already exists', 'error');
        } else if (error.message.includes('429') || error.message.includes('rate')) {
          setRateLimited(true);
          showToast('Too many attempts. Please wait before trying again.', 'error');
          setTimeout(() => setRateLimited(false), 10000);
        } else if (error.message.includes('cancelled') || error.message.includes('timeout')) {
          showToast('Passkey operation was cancelled or timed out', 'error');
        } else {
          showToast(error.message, 'error');
        }
      }
    } finally {
      setLoading(false);
    }
  };

  if (!isWebAuthnSupported) {
    return (
      <main className="flex-1 flex items-center justify-center p-4">
        <div className="max-w-md w-full bg-surface border border-border rounded-xl p-8 text-center">
          <div className="text-red-400 mb-4">
            <svg className="w-16 h-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
              />
            </svg>
          </div>
          <h1 className="font-display text-2xl mb-4">Browser Not Supported</h1>
          <p className="text-text-muted">
            Your browser does not support passkeys (WebAuthn). Please use a modern browser like
            Chrome, Firefox, Safari, or Edge.
          </p>
        </div>
      </main>
    );
  }

  return (
    <main className="flex-1 flex items-center justify-center p-4">
      <div className="max-w-md w-full">
        <div className="text-center mb-8">
          <h1 className="font-display text-4xl text-accent mb-2">EventHub</h1>
          <p className="text-text-muted">
            {mode === 'login' ? 'Sign in with your passkey' : 'Create your account'}
          </p>
        </div>

        <div className="bg-surface border border-border rounded-xl p-8">
          {/* Mode Toggle */}
          <div className="flex mb-6 bg-surface-light rounded-lg p-1">
            <button
              onClick={() => setMode('login')}
              className={`flex-1 py-2 px-4 rounded-md text-sm font-medium transition-colors ${
                mode === 'login'
                  ? 'bg-accent text-background'
                  : 'text-text-muted hover:text-text'
              }`}
            >
              Sign In
            </button>
            <button
              onClick={() => setMode('register')}
              className={`flex-1 py-2 px-4 rounded-md text-sm font-medium transition-colors ${
                mode === 'register'
                  ? 'bg-accent text-background'
                  : 'text-text-muted hover:text-text'
              }`}
            >
              Register
            </button>
          </div>

          {mode === 'login' ? (
            <div className="space-y-4">
              <p className="text-text-muted text-sm text-center">
                Click below to authenticate using your registered passkey
              </p>
              <button
                onClick={handleLogin}
                disabled={loading || rateLimited}
                className="btn-primary w-full flex items-center justify-center gap-2"
              >
                {loading ? (
                  <span className="animate-spin rounded-full h-5 w-5 border-t-2 border-b-2 border-current"></span>
                ) : (
                  <>
                    <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"
                      />
                    </svg>
                    Login with Passkey
                  </>
                )}
              </button>
            </div>
          ) : (
            <form onSubmit={handleRegister} className="space-y-4">
              <div>
                <label htmlFor="email" className="block text-sm text-text-muted mb-1">
                  Email Address
                </label>
                <input
                  type="email"
                  id="email"
                  required
                  className="input"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="you@example.com"
                />
              </div>

              <div>
                <label htmlFor="displayName" className="block text-sm text-text-muted mb-1">
                  Display Name <span className="opacity-50">(optional)</span>
                </label>
                <input
                  type="text"
                  id="displayName"
                  className="input"
                  value={displayName}
                  onChange={(e) => setDisplayName(e.target.value)}
                  placeholder="John Doe"
                />
              </div>

              <button
                type="submit"
                disabled={loading || rateLimited}
                className="btn-primary w-full flex items-center justify-center gap-2"
              >
                {loading ? (
                  <span className="animate-spin rounded-full h-5 w-5 border-t-2 border-b-2 border-current"></span>
                ) : (
                  <>
                    <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"
                      />
                    </svg>
                    Create Account with Passkey
                  </>
                )}
              </button>
            </form>
          )}

          <p className="text-text-muted text-xs text-center mt-6">
            Passkeys are secure and passwordless. Your device will prompt you to verify with
            biometrics or a PIN.
          </p>
        </div>
      </div>
    </main>
  );
}
