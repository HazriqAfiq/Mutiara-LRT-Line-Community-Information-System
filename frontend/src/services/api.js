/**
 * services/api.js
 *
 * Centralised Axios client for the Laravel Sanctum REST API.
 */
import axios from 'axios';

const RAW_API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api';
export const API_BASE_URL = RAW_API_BASE_URL.replace(/\/+$/, '');
export const API_ROOT_URL = API_BASE_URL.replace(/\/api$/, '');

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  withCredentials: true,
  withXSRFToken: true,
});

let csrfRequestPromise = null;

/**
 * Fetch Sanctum CSRF cookie from the server root (/sanctum/csrf-cookie)
 * before session-changing guest requests.
 */
export async function ensureCsrfCookie(force = false) {
  if (!csrfRequestPromise || force) {
    csrfRequestPromise = axios
      .get(`${API_ROOT_URL}/sanctum/csrf-cookie`, {
        withCredentials: true,
        withXSRFToken: true,
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      })
      .finally(() => {
        csrfRequestPromise = null;
      });
  }
  return csrfRequestPromise;
}

/**
 * Extract a user-facing error message from an Axios/Laravel error response.
 */
export function extractApiErrorMessage(error, fallback = 'An unexpected error occurred.') {
  if (!error) return fallback;
  const status = error.response?.status;
  const data = error.response?.data;

  if (!error.response) {
    return 'Unable to reach the server. Please verify the API service is running.';
  }
  if (status === 413) {
    return 'Uploaded file exceeds the maximum allowed size (5 MB).';
  }
  if (status === 419) {
    return 'Your security session expired. Please refresh and try again.';
  }
  if (data?.errors && typeof data.errors === 'object') {
    const firstField = Object.values(data.errors)[0];
    if (Array.isArray(firstField) && firstField.length > 0) {
      return firstField[0];
    }
  }
  if (typeof data?.message === 'string' && data.message.trim()) {
    return data.message;
  }
  return fallback;
}

api.interceptors.request.use(
  (config) => {
    // Allow browser to generate multipart/form-data boundary when sending FormData
    if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
      if (config.headers && typeof config.headers.delete === 'function') {
        config.headers.delete('Content-Type');
      } else if (config.headers) {
        delete config.headers['Content-Type'];
      }
    }
    return config;
  },
  (error) => Promise.reject(error),
);

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config;
    const status = error.response?.status;
    const requestUrl = originalRequest?.url || '';

    // Refresh CSRF cookie once automatically on 419 unless already retried
    if (status === 419 && originalRequest && !originalRequest._csrfRetried) {
      originalRequest._csrfRetried = true;
      try {
        await ensureCsrfCookie(true);
        return api(originalRequest);
      } catch {
        // Fall through with original error
      }
    }

    // Notify AuthContext on 401 for non-session-probe requests without hard redirect loops
    const isSessionProbe = requestUrl === '/user' || requestUrl.endsWith('/user');
    const isGuestAuthAction = requestUrl.endsWith('/login') || requestUrl.endsWith('/register');
    if (status === 401 && !isSessionProbe && !isGuestAuthAction) {
      window.dispatchEvent(new CustomEvent('mutiara:unauthorized'));
    }

    error.userMessage = extractApiErrorMessage(error, error.message);
    return Promise.reject(error);
  },
);

export default api;
