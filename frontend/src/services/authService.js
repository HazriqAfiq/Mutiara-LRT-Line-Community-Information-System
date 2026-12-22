/**
 * services/authService.js
 *
 * Login, registration and session handling through the Laravel API.
 *
 *   POST /api/login     returns { token, data: user }
 *   POST /api/register  returns { data: user }
 *   POST /api/logout
 *   GET  /api/user      returns { data: user }
 *   PUT  /api/user      returns { data: user }
 *
 * The Sanctum token is kept in localStorage as 'auth_token' and api.js sends it
 * with every request. The user object is cached beside it because other services
 * need getCurrentUser() to answer without waiting for a request.
 */
import api from './api';

const TOKEN_KEY = 'auth_token';
const SESSION_KEY = 'mutiara_auth_user';

function clearSession() {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(SESSION_KEY);
}

/**
 * Log in with email and password.
 *
 * @param {{ email: string, password: string }} credentials
 * @returns {Promise<{ data: object }>}
 */
export async function login({ email, password }) {
  const { data } = await api.post('/login', { email: email.trim(), password });
  localStorage.setItem(TOKEN_KEY, data.token);
  localStorage.setItem(SESSION_KEY, JSON.stringify(data.data));
  return { data: data.data };
}

/**
 * Register a new account. The API always gives it the "user" role.
 * Does NOT log in, so the caller can redirect to /login.
 *
 * @param {{ name: string, email: string, password: string, phone: string, communityType: string }} data
 * @returns {Promise<{ data: object }>}
 */
export async function register({ name, email, password, phone, communityType }) {
  const response = await api.post('/register', { name, email, password, phone, communityType });
  return response.data;
}

/** Log out. The local session is cleared even if the API cannot be reached. */
export async function logout() {
  try {
    await api.post('/logout');
  } catch (err) {
    console.warn('Could not end the session on the server:', err);
  } finally {
    clearSession();
  }
}

/**
 * Get the cached user of the current session, or null when signed out.
 *
 * @returns {object|null}
 */
export function getCurrentUser() {
  try {
    if (!localStorage.getItem(TOKEN_KEY)) return null;
    return JSON.parse(localStorage.getItem(SESSION_KEY));
  } catch {
    return null;
  }
}

/**
 * Check the saved token with the API and refresh the cached user.
 * Keeps the cached user if the API is only unreachable.
 *
 * @returns {Promise<object|null>}
 */
export async function fetchCurrentUser() {
  if (!localStorage.getItem(TOKEN_KEY)) return null;

  try {
    const { data } = await api.get('/user');
    localStorage.setItem(SESSION_KEY, JSON.stringify(data.data));
    return data.data;
  } catch (err) {
    if (err.response?.status === 401) {
      clearSession();
      return null;
    }
    return getCurrentUser();
  }
}

/**
 * Update the signed-in user's own name and phone number.
 *
 * @param {{ name: string, phone: string }} profile
 * @returns {Promise<{ data: object }>}
 */
export async function updateProfile({ name, phone }) {
  const { data } = await api.put('/user', { name: name.trim(), phone: phone.trim() });
  localStorage.setItem(SESSION_KEY, JSON.stringify(data.data));
  return { data: data.data };
}
