/**
 * Applicant Service (Admin)
 * Connected to GET/POST/PUT/DELETE /api/admin/applicants
 */
import api from './api';

export const applicantService = {
  async getAll({ search = '', page = 1, perPage = 10 } = {}) {
    const params = { page, per_page: perPage };
    if (search) params.search = search;

    const { data } = await api.get('/admin/applicants', { params });
    return {
      data: data.data,
      total: data.total,
      page: data.page,
      perPage: data.per_page,
      per_page: data.per_page,
      last_page: data.last_page,
    };
  },

  async getById(id) {
    const { data } = await api.get(`/admin/applicants/${id}`);
    return data;
  },

  async create(payload) {
    const cleaned = Object.fromEntries(
      Object.entries(payload).map(([k, v]) => [k, v === '' ? null : v]),
    );
    const { data } = await api.post('/admin/applicants', cleaned);
    return data;
  },

  async update(id, payload) {
    const cleaned = Object.fromEntries(
      Object.entries(payload).map(([k, v]) => [k, v === '' ? null : v]),
    );
    const { data } = await api.put(`/admin/applicants/${id}`, cleaned);
    return data;
  },

  async delete(id) {
    const { data } = await api.delete(`/admin/applicants/${id}`);
    return data;
  },
};

export default applicantService;
