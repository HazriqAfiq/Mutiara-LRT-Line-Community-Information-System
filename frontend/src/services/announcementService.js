/**
 * services/announcementService.js
 *
 * Construction & project announcement service backed by the Laravel REST API.
 */
import api from './api';

function hasMultipartFields(data) {
  return (
    (typeof File !== 'undefined' && data?.image instanceof File) ||
    Boolean(data?.remove_image)
  );
}

function buildAnnouncementFormData(data, isUpdate = false) {
  const formData = new FormData();

  if (isUpdate) {
    formData.append('_method', 'PUT');
  }

  Object.entries(data || {}).forEach(([key, value]) => {
    if (key === 'image') {
      if (typeof File !== 'undefined' && value instanceof File) {
        formData.append('image', value);
      }
      return;
    }

    if (key === 'remove_image') {
      if (value) {
        formData.append('remove_image', '1');
      }
      return;
    }

    if (value === undefined || value === null) {
      return;
    }

    formData.append(key, String(value));
  });

  return formData;
}

/**
 * Get announcements, optionally filtered (admin sees drafts; public sees published only).
 *
 * @param {{ search?: string, category?: string, status?: string, scope?: string }} [filters={}]
 * @returns {Promise<{ data: Array }>}
 */
export async function getAnnouncements(filters = {}) {
  const params = {};
  if (filters.search) params.search = filters.search;
  if (filters.category) params.category = filters.category;
  if (filters.status) params.status = filters.status;
  if (filters.scope) params.scope = filters.scope;

  const response = await api.get('/announcements', { params });
  return { data: Array.isArray(response.data) ? response.data : [] };
}

/**
 * Get a single announcement by ID.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getAnnouncement(id) {
  const response = await api.get(`/announcements/${id}`);
  return { data: response.data };
}

/**
 * Create a new announcement (admin only).
 * Uses multipart FormData when an image File is attached.
 *
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function createAnnouncement(data) {
  if (hasMultipartFields(data)) {
    const formData = buildAnnouncementFormData(data, false);
    const response = await api.post('/announcements', formData);
    return { data: response.data };
  }

  const response = await api.post('/announcements', data);
  return { data: response.data };
}

/**
 * Update an existing announcement (admin only).
 * Uses POST with `_method=PUT` when uploading/removing an image file.
 *
 * @param {number|string} id
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function updateAnnouncement(id, data) {
  if (hasMultipartFields(data)) {
    const formData = buildAnnouncementFormData(data, true);
    const response = await api.post(`/announcements/${id}`, formData);
    return { data: response.data };
  }

  const response = await api.put(`/announcements/${id}`, data);
  return { data: response.data };
}

/**
 * Delete an announcement by ID (admin only).
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function deleteAnnouncement(id) {
  const response = await api.delete(`/announcements/${id}`);
  return { data: response.data };
}
