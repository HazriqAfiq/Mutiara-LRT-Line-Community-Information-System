/**
 * services/roadClosureService.js
 *
 * Road closure and traffic advisory service backed by the Laravel REST API.
 */
import api from './api';

/**
 * Get all road closures with optional filters.
 *
 * @param {{ search?: string, status?: string, location?: string }} [filters={}]
 * @returns {Promise<{ data: Array }>}
 */
export async function getRoadClosures(filters = {}) {
  const params = {};
  if (filters.search) params.search = filters.search;
  if (filters.status) params.status = filters.status;
  if (filters.location) params.location = filters.location;

  const response = await api.get('/road-closures', { params });
  return { data: Array.isArray(response.data) ? response.data : [] };
}

/**
 * Get a single road closure by ID.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getRoadClosure(id) {
  const response = await api.get(`/road-closures/${id}`);
  return { data: response.data };
}

/**
 * Create a new road closure notice (admin only).
 *
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function createRoadClosure(data) {
  const response = await api.post('/road-closures', data);
  return { data: response.data };
}

/**
 * Update an existing road closure notice (admin only).
 *
 * @param {number|string} id
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function updateRoadClosure(id, data) {
  const response = await api.put(`/road-closures/${id}`, data);
  return { data: response.data };
}

/**
 * Delete a road closure notice (admin only).
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function deleteRoadClosure(id) {
  const response = await api.delete(`/road-closures/${id}`);
  return { data: response.data };
}
