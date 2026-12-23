/**
 * services/roadClosureService.js
 *
 * Road closure notices and traffic advisories through the Laravel API.
 * Every function resolves to { data }.
 *
 *   Public  GET     /api/road-closures
 *           GET     /api/road-closures/{id}
 *   Admin   POST    /api/road-closures
 *           PUT     /api/road-closures/{id}
 *           DELETE  /api/road-closures/{id}
 */
import api from './api';

/**
 * Get all road closures with optional filters. The API sends active ones first,
 * then scheduled, then completed.
 *
 * @param {{ search?: string, status?: string, location?: string }} filters
 * @returns {Promise<{ data: Array }>}
 */
export async function getRoadClosures(filters = {}) {
  const response = await api.get('/road-closures');
  let result = response.data.data;

  if (filters.search) {
    const q = filters.search.toLowerCase();
    result = result.filter(
      (r) =>
        r.title.toLowerCase().includes(q) ||
        r.road_name.toLowerCase().includes(q) ||
        r.location.toLowerCase().includes(q),
    );
  }

  if (filters.status) {
    result = result.filter((r) => r.status === filters.status);
  }

  if (filters.location) {
    const loc = filters.location.toLowerCase();
    result = result.filter((r) => r.location.toLowerCase().includes(loc));
  }

  return { data: result };
}

/**
 * Get a single road closure by ID.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getRoadClosure(id) {
  const response = await api.get(`/road-closures/${id}`);
  return response.data;
}

/**
 * Create a new road closure notice (admin only).
 *
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function createRoadClosure(data) {
  const response = await api.post('/road-closures', data);
  return response.data;
}

/**
 * Update an existing road closure (admin only).
 *
 * @param {number|string} id
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function updateRoadClosure(id, data) {
  const response = await api.put(`/road-closures/${id}`, data);
  return response.data;
}

/**
 * Delete a road closure notice (admin only).
 *
 * @param {number|string} id
 */
export async function deleteRoadClosure(id) {
  await api.delete(`/road-closures/${id}`);
}
