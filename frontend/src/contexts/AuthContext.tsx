import {
  createContext,
  useContext,
  useReducer,
  useEffect,
  useCallback,
  type ReactNode,
} from 'react';
import {
  isAuthenticated as checkAuth,
  logout as authLogout,
  registerPasskey,
  loginWithPasskey,
} from '../lib/auth';
import { getCurrentUser } from '../lib/api';
import type { User } from '../types';

interface AuthState {
  isAuthenticated: boolean;
  user: User | null;
  loading: boolean;
}

type AuthAction =
  | { type: 'SET_LOADING'; payload: boolean }
  | { type: 'SET_USER'; payload: User }
  | { type: 'LOGOUT' };

const initialState: AuthState = {
  isAuthenticated: false,
  user: null,
  loading: true,
};

function authReducer(state: AuthState, action: AuthAction): AuthState {
  switch (action.type) {
    case 'SET_LOADING':
      return { ...state, loading: action.payload };
    case 'SET_USER':
      return { ...state, isAuthenticated: true, user: action.payload, loading: false };
    case 'LOGOUT':
      return { ...state, isAuthenticated: false, user: null, loading: false };
    default:
      return state;
  }
}

interface AuthContextValue extends AuthState {
  login: () => Promise<void>;
  register: (email: string, displayName?: string) => Promise<void>;
  logout: () => void;
  isAdmin: boolean;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [state, dispatch] = useReducer(authReducer, initialState);

  const fetchUser = useCallback(async () => {
    try {
      const user = await getCurrentUser();
      dispatch({ type: 'SET_USER', payload: user });
    } catch {
      dispatch({ type: 'LOGOUT' });
    }
  }, []);

  useEffect(() => {
    if (checkAuth()) {
      fetchUser();
    } else {
      dispatch({ type: 'SET_LOADING', payload: false });
    }
  }, [fetchUser]);

  const login = useCallback(async () => {
    await loginWithPasskey();
    await fetchUser();
  }, [fetchUser]);

  const register = useCallback(
    async (email: string, displayName?: string) => {
      await registerPasskey(email, displayName);
      await fetchUser();
    },
    [fetchUser]
  );

  const logout = useCallback(() => {
    authLogout();
    dispatch({ type: 'LOGOUT' });
  }, []);

  const isAdmin = state.user?.roles.includes('ROLE_ADMIN') ?? false;

  return (
    <AuthContext.Provider
      value={{
        ...state,
        login,
        register,
        logout,
        isAdmin,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}
