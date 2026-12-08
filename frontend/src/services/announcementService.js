/**
 * Announcement Service
 * Connected to GET /api/announcements and /api/admin/announcements
 */
import api from './api';

export const announcementService = {
  /** Public: fetch published announcements */
  async getPublished() {
    const { data } = await api.get('/announcements');
    return data;
  },

  /** Admin: fetch all announcements */
  async getAll() {
    const { data } = await api.get('/admin/announcements');
    return data;
  },

  async getById(id) {
    const { data } = await api.get(`/admin/announcements/${id}`);
    return data;
  },

  async create(payload) {
    const { data } = await api.post('/admin/announcements', payload);
    return data;
  },

  async update(id, payload) {
    const { data } = await api.put(`/admin/announcements/${id}`, payload);
    return data;
  },

  async publish(id) {
    const { data } = await api.patch(`/admin/announcements/${id}/publish`);
    return data;
  },

  async unpublish(id) {
    const { data } = await api.patch(`/admin/announcements/${id}/unpublish`);
    return data;
  },

  async delete(id) {
    const { data } = await api.delete(`/admin/announcements/${id}`);
    return data;
  },
};

export default announcementService;
