/**
 * services/userService.js
 *
 * User account management for administrators through the Laravel API.
 *
 *   GET     /api/admin/users
 *   PATCH   /api/admin/users/{id}/status
 *   PATCH   /api/admin/users/{id}/role
 *   DELETE  /api/admin/users/{id}
 *
 * The API refuses any change an admin tries to make to their own account.
 */
import api from './api';

/**
 * Get every registered account.
 *
 * @returns {Promise<{ data: Array }>}
 */
export async function getUsers() {
  const response = await api.get('/admin/users');
  return response.data;
}

/**
 * Activate or suspend an account. A suspended user is signed out and cannot log in.
 *
 * @param {number} userId
 * @param {boolean} isActive
 * @returns {Promise<{ data: object }>}
 */
export async function setUserActive(userId, isActive) {
  const response = await api.patch(`/admin/users/${userId}/status`, { is_active: isActive });
  return response.data;
}

/**
 * Change the role of an account.
 * Directly implements UML Class Diagram: Role.assignRole()
 *
 * @param {number} userId
 * @param {'admin'|'user'} newRole
 * @returns {Promise<{ data: object }>}
 */
export async function assignRole(userId, newRole) {
  const response = await api.patch(`/admin/users/${userId}/role`, { role: newRole });
  return response.data;
}

/**
 * Permanently delete an account. Feedback it submitted is kept.
 *
 * @param {number} userId
 */
export async function deleteUser(userId) {
  await api.delete(`/admin/users/${userId}`);
}
