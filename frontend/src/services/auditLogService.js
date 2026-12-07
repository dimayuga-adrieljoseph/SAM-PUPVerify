/**
 * Audit Log Service (Admin)
 *
 * Mock implementation.
 * Expected endpoint: GET /api/admin/audit-logs
 */
import { delay } from '@/utils/helpers';
import { mockAuditLogs } from './mock/mockData';

export const auditLogService = {
  async getAll({ search = '', page = 1, perPage = 10 } = {}) {
    await delay(500);
    let filtered = [...mockAuditLogs];
    if (search) {
      const q = search.toLowerCase();
      filtered = filtered.filter(
        (l) =>
          l.username?.toLowerCase().includes(q) ||
          l.action_type?.toLowerCase().includes(q) ||
          l.module_name?.toLowerCase().includes(q) ||
          l.description?.toLowerCase().includes(q),
      );
    }
    const total = filtered.length;
    const data = filtered.slice((page - 1) * perPage, page * perPage);
    return { data, total, page, perPage, last_page: Math.ceil(total / perPage) };
  },
};

export default auditLogService;
