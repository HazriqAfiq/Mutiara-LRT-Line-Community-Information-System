/**
 * services/dashboardService.js
 *
 * Fetches server-computed KPI and chart analytics for Registered User and Admin dashboards.
 */
import api from './api';

/**
 * Administrator dashboard statistics (`GET /api/admin/dashboard`).
 *
 * @returns {Promise<{ data: object }>}
 */
export async function getAdminDashboardStats() {
  const response = await api.get('/admin/dashboard');
  return { data: response.data };
}

/**
 * Registered user dashboard statistics (`GET /api/dashboard`).
 *
 * @returns {Promise<{ data: object }>}
 */
export async function getUserDashboardStats() {
  const response = await api.get('/dashboard');
  return { data: response.data };
}
