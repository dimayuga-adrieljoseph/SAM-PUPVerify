/**
 * Announcement Service
 *
 * Mock implementation.
 * Expected endpoints: GET/POST/PUT/DELETE /api/announcements, /api/admin/announcements
 */
import { delay } from '@/utils/helpers';
import { mockAnnouncements } from './mock/mockData';

let announcements = [...mockAnnouncements];

export const announcementService = {
  /** Public: fetch published announcements */
  async getPublished() {
    await delay(400);
    return announcements
      .filter((a) => a.is_published)
      .sort((a, b) => {
        if (a.is_pinned !== b.is_pinned) return b.is_pinned - a.is_pinned;
        return new Date(b.published_at) - new Date(a.published_at);
      });
  },

  /** Admin: fetch all announcements */
  async getAll() {
    await delay(400);
    return [...announcements].sort(
      (a, b) => new Date(b.created_at) - new Date(a.created_at),
    );
  },

  async getById(id) {
    await delay(300);
    const item = announcements.find((a) => a.id === id);
    if (!item) throw new Error('Announcement not found.');
    return item;
  },

  async create(data) {
    await delay(600);
    const newItem = {
      id: Date.now(),
      slug: data.title.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, ''),
      is_published: false,
      is_pinned: false,
      published_at: null,
      expires_at: null,
      created_by: 1,
      created_at: new Date().toISOString(),
      ...data,
    };
    announcements.unshift(newItem);
    return newItem;
  },

  async update(id, data) {
    await delay(600);
    const index = announcements.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Announcement not found.');
    announcements[index] = { ...announcements[index], ...data };
    return announcements[index];
  },

  async publish(id) {
    await delay(400);
    const index = announcements.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Announcement not found.');
    announcements[index].is_published = true;
    announcements[index].published_at = new Date().toISOString();
    return announcements[index];
  },

  async unpublish(id) {
    await delay(400);
    const index = announcements.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Announcement not found.');
    announcements[index].is_published = false;
    return announcements[index];
  },

  async delete(id) {
    await delay(500);
    const index = announcements.findIndex((a) => a.id === id);
    if (index === -1) throw new Error('Announcement not found.');
    announcements.splice(index, 1);
    return { success: true };
  },
};

export default announcementService;
