/**
 * Examination Service (Admin)
 * Connected to GET/POST/PUT/DELETE /api/admin/examinations
 */
import api from './api';

export const examinationService = {
  async getAll(params = {}) {
    const { data } = await api.get('/admin/examinations', { params });
    return data;
  },

  async getById(id) {
    const { data } = await api.get(`/admin/examinations/${id}`);
    return data;
  },

  async create(payload) {
    const cleaned = Object.fromEntries(
      Object.entries(payload).map(([k, v]) => [k, v === '' ? null : v]),
    );
    const { data } = await api.post('/admin/examinations', cleaned);
    return data;
  },

  async update(id, payload) {
    const cleaned = Object.fromEntries(
      Object.entries(payload).map(([k, v]) => [k, v === '' ? null : v]),
    );
    const { data } = await api.put(`/admin/examinations/${id}`, cleaned);
    return data;
  },

  async release(id) {
    const { data } = await api.patch(`/admin/examinations/${id}/release`);
    return data;
  },

  async delete(id) {
    const { data } = await api.delete(`/admin/examinations/${id}`);
    return data;
  },
};

export default examinationService;
