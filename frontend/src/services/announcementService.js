/**
 * services/announcementService.js
 *
 * Construction announcements through the Laravel API. Every function resolves to { data }.
 *
 *   Public  GET     /api/announcements       (published only, admins get all)
 *           GET     /api/announcements/{id}
 *   Admin   POST    /api/announcements
 *           PUT     /api/announcements/{id}
 *           DELETE  /api/announcements/{id}
 */
import api from './api';

/**
 * Get all announcements, newest first, optionally filtered.
 *
 * @param {{ search?: string, category?: string, status?: string }} filters
 * @returns {Promise<{ data: Array }>}
 */
export async function getAnnouncements(filters = {}) {
  const response = await api.get('/announcements');
  let result = response.data.data;

  if (filters.search) {
    const q = filters.search.toLowerCase();
    result = result.filter(
      (a) =>
        a.title.toLowerCase().includes(q) ||
        a.description.toLowerCase().includes(q) ||
        a.location?.toLowerCase().includes(q),
    );
  }

  if (filters.category) {
    result = result.filter((a) => a.category === filters.category);
  }

  if (filters.status) {
    result = result.filter((a) => a.status === filters.status);
  }

  return { data: result };
}

/**
 * Get a single announcement by ID.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getAnnouncement(id) {
  const response = await api.get(`/announcements/${id}`);
  return response.data;
}

/**
 * Create a new announcement (admin only).
 *
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function createAnnouncement(data) {
  const response = await api.post('/announcements', data);
  return response.data;
}

/**
 * Update an existing announcement (admin only).
 *
 * @param {number|string} id
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function updateAnnouncement(id, data) {
  const response = await api.put(`/announcements/${id}`, data);
  return response.data;
}

/**
 * Delete an announcement by ID (admin only).
 *
 * @param {number|string} id
 */
export async function deleteAnnouncement(id) {
  await api.delete(`/announcements/${id}`);
}
