/**
 * Centralized Axios instance.
 * All service modules use this instance for live Laravel API requests.
 */
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

// Attach Sanctum bearer token automatically if present
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('admin_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Global response error handling & Laravel validation message extraction
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const requestUrl = error.config?.url || '';
    const isLoginRequest = requestUrl.includes('/auth/login');

    if (status === 401 && !isLoginRequest) {
      localStorage.removeItem('admin_token');
      localStorage.removeItem('admin_user');
      if (window.location.pathname !== '/admin/login') {
        window.location.href = '/admin/login';
      }
    }

    // Surface Laravel validation/API error messages via error.message
    const data = error.response?.data;
    if (data?.errors && typeof data.errors === 'object') {
      const firstFieldErrors = Object.values(data.errors).flat();
      if (firstFieldErrors.length > 0) {
        error.message = firstFieldErrors[0];
      }
    } else if (data?.message) {
      error.message = data.message;
    }

    return Promise.reject(error);
  },
);

export default api;
