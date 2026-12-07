/**
 * Authentication Service
 *
 * Mock implementation. Replace with real API calls when backend is ready.
 * Expected endpoint: POST /api/auth/login, POST /api/auth/logout
 */
import { delay } from '@/utils/helpers';

const MOCK_CREDENTIALS = [
  { email: 'superadmin@pup.edu.ph', password: 'password', role: 'super_admin', name: 'Super Administrator' },
  { email: 'admissions@pup.edu.ph', password: 'password', role: 'admin',       name: 'Admissions Admin' },
  { email: 'records@pup.edu.ph',    password: 'password', role: 'staff',       name: 'Records Staff' },
];

export const authService = {
  /**
   * Authenticate an administrator.
   * @param {{ email: string, password: string }} credentials
   * @returns {Promise<{ token: string, user: object }>}
   */
  async login(credentials) {
    await delay(800);
    const match = MOCK_CREDENTIALS.find(
      (c) => c.email === credentials.email && c.password === credentials.password,
    );
    if (!match) {
      throw { response: { status: 401, data: { message: 'Invalid email or password.' } } };
    }
    const token = `mock-token-${Date.now()}`;
    localStorage.setItem('admin_token', token);
    const user = { id: 1, name: match.name, email: match.email, role: match.role };
    localStorage.setItem('admin_user', JSON.stringify(user));
    return { token, user };
  },

  /**
   * Log out the current administrator.
   * @returns {Promise<void>}
   */
  async logout() {
    await delay(300);
    localStorage.removeItem('admin_token');
    localStorage.removeItem('admin_user');
  },

  /**
   * Return the currently stored user, if any.
   * @returns {{ id: number, name: string, email: string, role: string } | null}
   */
  getStoredUser() {
    const raw = localStorage.getItem('admin_user');
    return raw ? JSON.parse(raw) : null;
  },

  isAuthenticated() {
    return !!localStorage.getItem('admin_token');
  },
};

export default authService;
