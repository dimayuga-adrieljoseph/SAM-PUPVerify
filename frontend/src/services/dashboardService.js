/**
 * Dashboard Service (Admin)
 *
 * Mock implementation.
 * Expected endpoint: GET /api/admin/dashboard/stats
 */
import { delay } from '@/utils/helpers';
import { mockDashboardStats } from './mock/mockData';

export const dashboardService = {
  async getStats() {
    await delay(700);
    return { ...mockDashboardStats };
  },
};

export default dashboardService;
