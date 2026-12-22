/**
 * services/api.js
 *
 * Centralised Axios instance for the Laravel REST API (Part B).
 *
 * authService uses it already. The other services still use mock data
 * until their module moves to the API.
 *
 * The VITE_API_BASE_URL environment variable is read from .env
 * (see .env.example at the project root).
 */
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  withCredentials: true,
});

/**
 * Request interceptor — attach the Sanctum token that authService
 * stores in localStorage after login.
 */
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error),
);

// authService handles a 401 from these itself. On /login it means a wrong password,
// and a redirect would reload the page and lose the error message.
const AUTH_URLS = ['/login', '/logout', '/user'];

/**
 * Response interceptor — normalise errors.
 * Any other 401 means the session has ended, so redirect to login.
 */
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && !AUTH_URLS.includes(error.config?.url)) {
      localStorage.removeItem('auth_token');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  },
);

export default api;
