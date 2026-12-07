import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import authService from '@/services/authService';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(authService.getStoredUser());
  const loading = ref(false);
  const error = ref(null);

  const isAuthenticated = computed(() => !!user.value && authService.isAuthenticated());
  const isAdmin = computed(() => ['super_admin', 'admin'].includes(user.value?.role));
  const isSuperAdmin = computed(() => user.value?.role === 'super_admin');

  async function login(credentials) {
    loading.value = true;
    error.value = null;
    try {
      const result = await authService.login(credentials);
      user.value = result.user;
      return result;
    } catch (err) {
      error.value = err?.response?.data?.message || 'Login failed. Please try again.';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function logout() {
    await authService.logout();
    user.value = null;
  }

  return { user, loading, error, isAuthenticated, isAdmin, isSuperAdmin, login, logout };
});
