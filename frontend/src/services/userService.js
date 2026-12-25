/**
 * services/userService.js
 *
 * User directory and account management service for administration.
 */
import api from './api';

/**
 * Get all registered users (admin directory).
 * Supports optional query filters (e.g., search, role, status).
 *
 * @param {object} [params={}]
 * @returns {Promise<{ data: Array }>}
 */
export async function getUsers(params = {}) {
  const response = await api.get('/users', { params });
  return { data: Array.isArray(response.data) ? response.data : [] };
}

/**
 * Get a specific user by ID.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getUser(id) {
  const response = await api.get(`/users/${id}`);
  return { data: response.data };
}

/**
 * Backward compatibility alias for getUser.
 */
export async function getProfile(userId) {
  return getUser(userId);
}

/**
 * Update profile/status for a user (admin action).
 *
 * @param {number|string} userId
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function updateProfile(userId, data) {
  const response = await api.put(`/users/${userId}`, data);
  return { data: response.data };
}

/**
 * Assign or reassign a user's role (admin action).
 *
 * @param {number|string} userId
 * @param {'admin'|'user'} newRole
 * @returns {Promise<{ data: object }>}
 */
export async function assignRole(userId, newRole) {
  const response = await api.patch(`/users/${userId}/role`, { role: newRole });
  return { data: response.data };
}

/**
 * Permanently delete a user account from directory (admin action).
 *
 * @param {number|string} userId
 * @returns {Promise<{ data: object }>}
 */
export async function deleteUser(userId) {
  const response = await api.delete(`/users/${userId}`);
  return { data: response.data };
}

/**
 * Get the total number of feedback complaints logged by a specific user.
 *
 * @param {number|string} userId
 * @returns {Promise<{ count: number }>}
 */
export async function getUserFeedbackCount(userId) {
  const response = await api.get(`/users/${userId}/feedback-count`);
  return { count: Number(response.data?.count ?? 0) };
}
