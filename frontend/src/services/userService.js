/**
 * User Management Service (Admin)
 * Connected to GET/POST/PUT/PATCH/DELETE /api/admin/users
 */
import api from './api';

export const userService = {
  async getAll() {
    const { data } = await api.get('/admin/users');
    return data;
  },

  async getById(id) {
    const { data } = await api.get(`/admin/users/${id}`);
    return data;
  },

  async create(payload) {
    const { data } = await api.post('/admin/users', payload);
    return data;
  },

  async update(id, payload) {
    const { data } = await api.put(`/admin/users/${id}`, payload);
    return data;
  },

  async toggleActive(id) {
    const { data } = await api.patch(`/admin/users/${id}/toggle-active`);
    return data;
  },

  async delete(id) {
    const { data } = await api.delete(`/admin/users/${id}`);
    return data;
  },
};

export default userService;
