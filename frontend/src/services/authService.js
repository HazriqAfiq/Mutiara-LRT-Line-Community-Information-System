/**
 * services/authService.js
 *
 * Authentication and current-user profile service backed by Laravel Sanctum SPA sessions.
 */
import api, { ensureCsrfCookie } from './api';

/**
 * Log in with email and password.
 * Fetches /sanctum/csrf-cookie before authenticating and starts an HTTP-only cookie session.
 *
 * @param {{ email: string, password: string }} credentials
 * @returns {Promise<{ data: object }>}
 */
export async function login(credentials) {
  await ensureCsrfCookie();
  const response = await api.post('/login', {
    email: (credentials.email || '').trim().toLowerCase(),
    password: credentials.password || '',
  });
  return { data: response.data };
}

/**
 * Register a new community user account.
 * Sends password_confirmation for Laravel's confirmed rule and does NOT auto-login.
 *
 * @param {{ name: string, email: string, password: string, confirmPassword?: string, password_confirmation?: string, phone?: string, communityType?: string }} data
 * @returns {Promise<{ data: object }>}
 */
export async function register(data) {
  await ensureCsrfCookie();
  const response = await api.post('/register', {
    name: (data.name || '').trim(),
    email: (data.email || '').trim().toLowerCase(),
    phone: data.phone ? data.phone.trim() : null,
    communityType: data.communityType || 'Resident',
    password: data.password || '',
    password_confirmation: data.password_confirmation ?? data.confirmPassword ?? '',
  });
  return { data: response.data };
}

/**
 * Log out and invalidate the Laravel session.
 */
export async function logout() {
  try {
    await api.post('/logout');
  } catch (error) {
    if (error.response?.status !== 401 && error.response?.status !== 419) {
      throw error;
    }
  }
}

/**
 * Fetch the currently authenticated user from the backend session.
 * Returns null cleanly when unauthenticated (401).
 *
 * @returns {Promise<object|null>}
 */
export async function fetchCurrentUser() {
  try {
    const response = await api.get('/user');
    return response.data || null;
  } catch (error) {
    if (error.response?.status === 401 || error.response?.status === 403) {
      return null;
    }
    throw error;
  }
}

/**
 * Update the profile information for the currently authenticated user.
 *
 * @param {{ name: string, phone?: string, communityType?: string }} profileData
 * @returns {Promise<{ data: object }>}
 */
export async function updateProfile(profileData) {
  const response = await api.put('/user/profile', {
    name: (profileData.name || '').trim(),
    phone: profileData.phone ? profileData.phone.trim() : null,
    communityType: profileData.communityType || 'Resident',
  });
  return { data: response.data };
}
