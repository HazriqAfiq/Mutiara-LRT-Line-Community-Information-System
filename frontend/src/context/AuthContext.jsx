/**
 * context/AuthContext.jsx
 *
 * Provides authentication state and actions to the entire application.
 *
 * Restores the HTTP-only Sanctum session via GET /api/user on mount and
 * keeps guest pages usable when unauthenticated (401).
 */
import { createContext, useContext, useState, useEffect, useCallback } from 'react';
import {
  login as loginService,
  register as registerService,
  logout as logoutService,
  fetchCurrentUser,
} from '../services/authService';
import { clearFeedbackDraft, loadFeedbackDraft } from '../utils/feedbackDraft';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser]       = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;

    async function restoreSession() {
      try {
        const currentUser = await fetchCurrentUser();
        if (active) {
          setUser(currentUser);
        }
      } catch {
        if (active) {
          setUser(null);
        }
      } finally {
        if (active) {
          setLoading(false);
        }
      }
    }

    restoreSession();

    const handleUnauthorized = () => {
      if (active) {
        setUser(null);
      }
    };
    window.addEventListener('mutiara:unauthorized', handleUnauthorized);

    return () => {
      active = false;
      window.removeEventListener('mutiara:unauthorized', handleUnauthorized);
    };
  }, []);

  /**
   * Log in with email and password.
   * Updates state and returns user object.
   */
  const login = useCallback(async (credentials) => {
    const response = await loginService(credentials);
    // Deletes a draft that belongs to another account
    loadFeedbackDraft(response.data?.id);
    try {
      // Left behind by a sign out from a public page
      sessionStorage.removeItem('mutiara_logging_out');
    } catch {
      // Ignore sessionStorage errors
    }
    setUser(response.data);
    return response.data;
  }, []);

  /**
   * Register a new account.
   * Does NOT auto-login so the user can be routed to /login to sign in.
   */
  const register = useCallback(async (data) => {
    const response = await registerService(data);
    return response.data;
  }, []);

  /**
   * Log out — clears state and invalidates backend session.
   */
  const logout = useCallback(async () => {
    clearFeedbackDraft();
    try {
      sessionStorage.setItem('mutiara_logging_out', 'true');
    } catch {
      // Ignore sessionStorage errors
    }
    try {
      await logoutService();
    } finally {
      setUser(null);
    }
  }, []);

  /**
   * Synchronize updated user profile across components (e.g. after profile edit).
   */
  const updateUser = useCallback((updatedData) => {
    setUser((prev) => (prev ? { ...prev, ...updatedData } : null));
  }, []);

  const isAuthenticated = Boolean(user);
  const isAdmin         = user?.role === 'admin';

  const value = {
    user,
    loading,
    isAuthenticated,
    isAdmin,
    login,
    register,
    logout,
    updateUser,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

/**
 * Custom hook to consume the AuthContext safely.
 */
export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used inside an <AuthProvider>. Check main.jsx.');
  }
  return context;
}
