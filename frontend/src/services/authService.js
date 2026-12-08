/**
 * Authentication Service
 * Connected to Laravel Sanctum endpoints: POST /api/auth/login, POST /api/auth/logout, GET /api/auth/me
 */
import api from './api';

export const authService = {
  /**
   * Authenticate an administrator.
   * @param {{ email: string, password: string }} credentials
   * @returns {Promise<{ token: string, user: object }>}
   */
  async login(credentials) {
    const { data } = await api.post('/auth/login', credentials);
    localStorage.setItem('admin_token', data.token);
    localStorage.setItem('admin_user', JSON.stringify(data.user));
    return data;
  },

  /**
   * Log out the current administrator and revoke the bearer token.
   * @returns {Promise<void>}
   */
  async logout() {
    try {
      await api.post('/auth/logout');
    } catch {
      // Clear local session even if the token already expired server-side
    } finally {
      localStorage.removeItem('admin_token');
      localStorage.removeItem('admin_user');
    }
  },

  /**
   * Fetch the authenticated administrator profile.
   * @returns {Promise<object>}
   */
  async me() {
    const { data } = await api.get('/auth/me');
    localStorage.setItem('admin_user', JSON.stringify(data.user));
    return data.user;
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
