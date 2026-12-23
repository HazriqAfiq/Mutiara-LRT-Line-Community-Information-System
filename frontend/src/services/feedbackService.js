/**
 * services/feedbackService.js
 *
 * Community complaints, business disruption reports and official responses
 * through the Laravel API. Every function resolves to { data }.
 *
 *   User   GET/POST  /api/feedback
 *          GET       /api/feedback/{id}
 *          GET       /api/feedback/{id}/responses
 *   Admin  GET       /api/admin/feedback
 *          PATCH     /api/admin/feedback/{id}/status
 *          POST      /api/admin/feedback/{id}/responses
 *          PUT       /api/admin/feedback-responses/{id}
 */
import api from './api';

/** Feedback submitted by the signed-in user, newest first. The API knows who that is. */
export async function getMyFeedback() {
  const response = await api.get('/feedback');
  return response.data;
}

/** All feedback with its submitter as `user`, newest first (admin only). */
export async function getAllFeedback() {
  const response = await api.get('/admin/feedback');
  return response.data;
}

/** One feedback record with its responses. Admins also get the submitter as `user`. */
export async function getFeedback(id) {
  const response = await api.get(`/feedback/${id}`);
  return response.data;
}

/** Official responses for one feedback record, oldest first. */
export async function getFeedbackResponses(feedbackId) {
  const response = await api.get(`/feedback/${feedbackId}/responses`);
  return response.data;
}

/** Send a submission as form data because it can include a photo. */
async function submitFeedback(fields) {
  const form = new FormData();
  Object.entries(fields).forEach(([name, value]) => {
    if (value) form.append(name, value);
  });

  // Without this, the JSON default in api.js would drop the photo.
  const response = await api.post('/feedback', form, {
    headers: { 'Content-Type': 'multipart/form-data' },
  });
  return response.data;
}

/**
 * CB01: submit a construction complaint.
 *
 * @param {{ title: string, complaintCategory: string, location: string, description: string, photo?: File|null }} data
 */
export async function reportComplaint({ title, complaintCategory, location, description, photo }) {
  return submitFeedback({
    feedbackType: 'complaint', title, complaintCategory, location, description, photo,
  });
}

/**
 * CB02: submit a business disruption report (Business Owner accounts only).
 *
 * @param {{ title: string, businessName: string, disruptionType: string, location: string, description: string, photo?: File|null }} data
 */
export async function reportBusinessDisruption({
  title, businessName, disruptionType, location, description, photo,
}) {
  return submitFeedback({
    feedbackType: 'business', title, businessName, disruptionType, location, description, photo,
  });
}

/**
 * Update feedback status (admin only).
 *
 * @param {number|string} id
 * @param {'pending'|'in_progress'|'resolved'} status
 */
export async function updateFeedbackStatus(id, status) {
  const response = await api.patch(`/admin/feedback/${id}/status`, { status });
  return response.data;
}

/** Add an official response (admin only). The API records which admin sent it. */
export async function addFeedbackResponse(feedbackId, message, actionTaken = '') {
  const response = await api.post(`/admin/feedback/${feedbackId}/responses`, { message, actionTaken });
  return response.data;
}

/**
 * Edit an official response (admin only).
 *
 * @param {number|string} responseId
 * @param {{ message: string, actionTaken: string }} updateData
 */
export async function updateFeedbackResponse(responseId, { message, actionTaken }) {
  const response = await api.put(`/admin/feedback-responses/${responseId}`, { message, actionTaken });
  return response.data;
}
