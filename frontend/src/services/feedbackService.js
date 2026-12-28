/**
 * services/feedbackService.js
 *
 * Community feedback and liaison response service backed by Laravel REST API.
 */
import api from './api';

/**
 * Get feedback submitted by the currently authenticated user.
 *
 * @returns {Promise<{ data: Array }>}
 */
export async function getMyFeedback() {
  const response = await api.get('/my-feedback');
  return { data: Array.isArray(response.data) ? response.data : [] };
}

/**
 * Get all feedback across the platform (admin use) with server-side filters.
 * When `with_meta` is true, Laravel returns `{ data, meta }`.
 *
 * @param {{ search?: string, status?: string, category?: string, location?: string, date_from?: string, date_to?: string, with_meta?: boolean }} [filters={}]
 * @returns {Promise<{ data: Array, meta?: object }>}
 */
export async function getAllFeedback(filters = {}) {
  const params = {};
  if (filters.search) params.search = filters.search;
  if (filters.status) params.status = filters.status;
  if (filters.category) params.category = filters.category;
  if (filters.location) params.location = filters.location;
  if (filters.date_from) params.date_from = filters.date_from;
  if (filters.date_to) params.date_to = filters.date_to;
  if (filters.with_meta) params.with_meta = 1;

  const response = await api.get('/feedback', { params });
  const payload = response.data;

  if (payload && !Array.isArray(payload) && Array.isArray(payload.data)) {
    return { data: payload.data, meta: payload.meta };
  }
  return { data: Array.isArray(payload) ? payload : [] };
}

/**
 * Get a single feedback record by ID with associated responses and status timeline.
 *
 * @param {number|string} id
 * @returns {Promise<{ data: object }>}
 */
export async function getFeedback(id) {
  const response = await api.get(`/feedback/${id}`);
  return { data: response.data };
}

/**
 * Get responses for a specific feedback ticket.
 *
 * @param {number|string} feedbackId
 * @returns {Promise<{ data: Array }>}
 */
export async function getFeedbackResponses(feedbackId) {
  const response = await api.get(`/feedback/${feedbackId}/responses`);
  return { data: Array.isArray(response.data) ? response.data : [] };
}

/**
 * Submit a new feedback complaint or business disruption notice.
 * Uses multipart FormData when an image File is attached (browser sets boundary).
 * The API saves one record for each submissionId, so trying again is safe.
 *
 * @param {object} data
 * @returns {Promise<{ data: object }>}
 */
export async function createFeedback(data) {
  const isBusiness = data.feedbackType === 'business' || Boolean(data.businessName);
  const feedbackType = isBusiness ? 'business' : 'complaint';

  const hasFile = typeof File !== 'undefined' && data.attachment instanceof File;

  if (hasFile) {
    const formData = new FormData();
    formData.append('feedbackType', feedbackType);
    formData.append('title', (data.title || '').trim());
    formData.append('location', (data.location || '').trim());
    formData.append('description', (data.description || '').trim());

    if (isBusiness) {
      formData.append('category', data.category || 'Business Access');
      formData.append('businessName', (data.businessName || '').trim());
      formData.append('disruptionType', (data.disruptionType || '').trim());
    } else {
      formData.append('category', data.category || data.complaintCategory || 'Other');
      formData.append('complaintCategory', data.complaintCategory || data.category || 'Construction Noise');
    }

    if (data.submissionId) formData.append('submissionId', data.submissionId);
    if (data.accountId) formData.append('accountId', data.accountId);
    formData.append('attachment', data.attachment);

    const response = await api.post('/feedback', formData);
    return { data: response.data };
  }

  const jsonPayload = {
    feedbackType,
    title: (data.title || '').trim(),
    location: (data.location || '').trim(),
    description: (data.description || '').trim(),
    ...(data.submissionId ? { submissionId: data.submissionId } : {}),
    ...(data.accountId ? { accountId: data.accountId } : {}),
    ...(isBusiness
      ? {
          category: data.category || 'Business Access',
          businessName: (data.businessName || '').trim(),
          disruptionType: (data.disruptionType || '').trim(),
        }
      : {
          category: data.category || data.complaintCategory || 'Other',
          complaintCategory: data.complaintCategory || data.category || 'Construction Noise',
        }),
  };

  const response = await api.post('/feedback', jsonPayload);
  return { data: response.data };
}

/**
 * Specialized Subclass Method: BusinessFeedback.reportBusinessDisruption()
 */
export async function reportBusinessDisruption(data) {
  return createFeedback({
    ...data,
    feedbackType: 'business',
    category: 'Business Access',
  });
}

/**
 * Specialized Subclass Method: ConstructionComplaint.reportComplaint()
 */
export async function reportComplaint(data) {
  return createFeedback({
    ...data,
    feedbackType: 'complaint',
    complaintCategory: data.complaintCategory || data.category,
  });
}

/**
 * Update feedback status (admin action).
 *
 * @param {number|string} id
 * @param {'pending'|'in_progress'|'resolved'} status
 * @param {string} [note]
 * @returns {Promise<{ data: object }>}
 */
export async function updateFeedbackStatus(id, status, note) {
  const payload = note ? { status, note } : { status };
  const response = await api.patch(`/feedback/${id}/status`, payload);
  return { data: response.data };
}

/**
 * Add an official admin response and optionally update ticket status atomically.
 *
 * Supports both:
 *   addFeedbackResponse(feedbackId, message, { actionTaken, status })
 *   addFeedbackResponse(feedbackId, message, adminIdentity, actionTaken, status)
 *
 * @returns {Promise<{ data: object }>}
 */
export async function addFeedbackResponse(
  feedbackId,
  message,
  actionOrAdmin = '',
  maybeActionTaken = '',
  maybeStatus = null,
) {
  let actionTaken = '';
  let status = null;

  if (
    typeof actionOrAdmin === 'object' &&
    actionOrAdmin !== null &&
    ('actionTaken' in actionOrAdmin || 'status' in actionOrAdmin)
  ) {
    actionTaken = actionOrAdmin.actionTaken || '';
    status = actionOrAdmin.status || null;
  } else if (typeof actionOrAdmin === 'string') {
    actionTaken = actionOrAdmin;
    status = typeof maybeActionTaken === 'string' ? maybeActionTaken || maybeStatus : maybeStatus;
  } else {
    actionTaken = maybeActionTaken || '';
    status = maybeStatus || null;
  }

  const payload = {
    message: (message || '').trim(),
    actionTaken: (actionTaken || '').trim(),
  };
  if (status) {
    payload.status = status;
  }

  const response = await api.post(`/feedback/${feedbackId}/responses`, payload);
  return { data: response.data };
}

/**
 * Update an existing admin response.
 *
 * @param {number|string} responseId
 * @param {{ message?: string, responseMessage?: string, actionTaken?: string }} updateData
 * @returns {Promise<{ data: object }>}
 */
export async function updateFeedbackResponse(responseId, updateData) {
  const payload = {
    message: (updateData.message ?? updateData.responseMessage ?? '').trim(),
    actionTaken: (updateData.actionTaken ?? '').trim(),
  };
  const response = await api.put(`/feedback-responses/${responseId}`, payload);
  return { data: response.data };
}
