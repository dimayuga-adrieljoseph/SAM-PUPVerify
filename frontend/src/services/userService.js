/**
 * User Management Service (Admin)
 *
 * Mock implementation.
 * Expected endpoints: GET/POST/PUT/DELETE /api/admin/users
 */
import { delay } from '@/utils/helpers';
import { mockUsers } from './mock/mockData';

let users = [...mockUsers];

export const userService = {
  async getAll() {
    await delay(500);
    return [...users];
  },

  async getById(id) {
    await delay(300);
    const user = users.find((u) => u.id === id);
    if (!user) throw new Error('User not found.');
    return user;
  },

  async create(data) {
    await delay(700);
    const newUser = { id: Date.now(), is_active: true, last_login_at: null, created_at: new Date().toISOString(), ...data };
    users.push(newUser);
    return newUser;
  },

  async update(id, data) {
    await delay(600);
    const index = users.findIndex((u) => u.id === id);
    if (index === -1) throw new Error('User not found.');
    users[index] = { ...users[index], ...data };
    return users[index];
  },

  async toggleActive(id) {
    await delay(400);
    const index = users.findIndex((u) => u.id === id);
    if (index === -1) throw new Error('User not found.');
    users[index].is_active = !users[index].is_active;
    return users[index];
  },

  async delete(id) {
    await delay(500);
    const index = users.findIndex((u) => u.id === id);
    if (index === -1) throw new Error('User not found.');
    users.splice(index, 1);
    return { success: true };
  },
};

export default userService;
