/**
 * Audit Log Service (Admin)
 * Connected to GET /api/admin/audit-logs
 */
import api from './api';

export const auditLogService = {
  async getAll({ search = '', page = 1, perPage = 10, actionType = '', moduleName = '' } = {}) {
    const params = { page, per_page: perPage };
    if (search) params.search = search;
    if (actionType) params.action_type = actionType;
    if (moduleName) params.module_name = moduleName;

    const { data } = await api.get('/admin/audit-logs', { params });
    return {
      data: data.data,
      total: data.total,
      page: data.page,
      perPage: data.per_page,
      per_page: data.per_page,
      last_page: data.last_page,
    };
  },
};

export default auditLogService;
