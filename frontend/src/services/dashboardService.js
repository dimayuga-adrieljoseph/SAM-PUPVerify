/**
 * Dashboard Service (Admin)
 * Connected to GET /api/admin/dashboard/stats
 */
import api from './api';

export const dashboardService = {
  async getStats() {
    const { data } = await api.get('/admin/dashboard/stats');
    return data;
  },
};

export default dashboardService;
