<template>
  <div class="admin-layout">
    <!-- Glass Sidebar -->
    <Transition name="slide-left">
      <aside
        v-show="sidebarVisible"
        class="admin-sidebar glass-sidebar"
        role="navigation"
        aria-label="Admin sidebar"
      >
        <!-- Brand -->
        <div class="sidebar-brand">
          <div class="sidebar-logo" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 36 36" fill="none">
              <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
                fill="rgba(255,215,0,0.90)"/>
              <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans','Inter',sans-serif"
                font-size="11" font-weight="800" fill="#800000" letter-spacing="-0.5">PV</text>
            </svg>
          </div>
          <div class="sidebar-brand-text">
            <span class="sidebar-brand-name">PUPVerify</span>
            <span class="sidebar-brand-sub">Admin Portal</span>
          </div>
          <!-- Mobile close -->
          <button
            class="sidebar-close-btn lg:hidden"
            @click="sidebarOpen = false"
            aria-label="Close sidebar"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>

        <!-- Navigation -->
        <nav class="sidebar-nav" aria-label="Admin navigation">
          <div class="sidebar-nav-group">
            <span class="sidebar-nav-label">Main</span>
            <SidebarLink to="/admin/dashboard"     icon="grid"         label="Dashboard" />
            <SidebarLink to="/admin/applicants"    icon="users"        label="Applicants" />
            <SidebarLink to="/admin/examinations"  icon="clipboard"    label="Examinations" />
            <SidebarLink to="/admin/results"       icon="check-square" label="Results" />
            <SidebarLink to="/admin/announcements" icon="bell"         label="Announcements" />
          </div>
          <div class="sidebar-divider"></div>
          <div class="sidebar-nav-group">
            <span class="sidebar-nav-label">System</span>
            <SidebarLink to="/admin/audit-logs"    icon="list"    label="Audit Logs" />
            <SidebarLink to="/admin/users"         icon="shield"  label="User Management" />
          </div>
        </nav>

        <!-- User + Logout -->
        <div class="sidebar-footer">
          <div class="sidebar-user">
            <div class="sidebar-avatar" aria-hidden="true">
              {{ authStore.user?.name?.[0]?.toUpperCase() ?? '?' }}
            </div>
            <div class="sidebar-user-info min-w-0">
              <div class="sidebar-user-name">{{ authStore.user?.name ?? 'Admin' }}</div>
              <div class="sidebar-user-email">{{ authStore.user?.email }}</div>
            </div>
          </div>
          <div class="sidebar-footer-actions">
            <span class="role-badge">{{ roleLabel }}</span>
            <button @click="handleLogout" class="logout-btn" aria-label="Sign out">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
              </svg>
              Sign out
            </button>
          </div>
        </div>
      </aside>
    </Transition>

    <!-- Mobile overlay -->
    <Transition name="overlay">
      <div
        v-if="sidebarOpen && !isLargeScreen"
        class="sidebar-overlay"
        @click="sidebarOpen = false"
        aria-hidden="true"
      ></div>
    </Transition>

    <!-- Main content area -->
    <div class="admin-content" :class="{ 'admin-content--shifted': isLargeScreen }">
      <!-- Top Bar -->
      <header class="admin-topbar" role="banner">
        <div class="topbar-inner">
          <div class="topbar-left">
            <!-- Mobile hamburger -->
            <button
              class="topbar-menu-btn"
              @click="sidebarOpen = !sidebarOpen"
              aria-label="Toggle sidebar"
              :aria-expanded="sidebarOpen"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
            </button>

            <!-- Breadcrumb / Page title -->
            <div class="topbar-title">
              <span class="topbar-title-text">{{ pageTitle }}</span>
            </div>
          </div>

          <div class="topbar-right">
            <!-- User quick info -->
            <div class="topbar-user">
              <div class="topbar-avatar" aria-hidden="true">
                {{ authStore.user?.name?.[0]?.toUpperCase() ?? '?' }}
              </div>
              <span class="topbar-user-name hidden sm:block">{{ authStore.user?.name }}</span>
            </div>
          </div>
        </div>
      </header>

      <!-- Mock data notice -->
      <div class="mock-banner" role="status">
        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z"/>
        </svg>
        <span>Running on mock data — backend integration pending.</span>
      </div>

      <!-- Page content -->
      <main class="admin-page" role="main">
        <Transition name="page" mode="out-in">
          <RouterView :key="$route.name" />
        </Transition>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/authStore';
import { ROLE_LABELS } from '@/utils/helpers';
import SidebarLink from '@/components/SidebarLink.vue';

const authStore   = useAuthStore();
const router      = useRouter();
const route       = useRoute();
const sidebarOpen = ref(false);
const isLargeScreen = ref(false);

const sidebarVisible = computed(() =>
  isLargeScreen.value ? true : sidebarOpen.value
);

const roleLabel = computed(() => ROLE_LABELS[authStore.user?.role] ?? authStore.user?.role ?? '');

const PAGE_TITLES = {
  'admin-dashboard':     'Dashboard',
  'admin-applicants':    'Applicant Management',
  'admin-examinations':  'Examination Management',
  'admin-results':       'Results Management',
  'admin-announcements': 'Announcements',
  'admin-audit-logs':    'Audit Logs',
  'admin-users':         'User Management',
};

const pageTitle = computed(() => PAGE_TITLES[route.name] ?? 'Admin Portal');

function checkScreenSize() {
  isLargeScreen.value = window.innerWidth >= 1024;
  if (isLargeScreen.value) sidebarOpen.value = false;
}

// Close sidebar on route change (mobile)
watch(() => route.path, () => {
  if (!isLargeScreen.value) sidebarOpen.value = false;
});

onMounted(() => {
  checkScreenSize();
  window.addEventListener('resize', checkScreenSize, { passive: true });
});

onUnmounted(() => {
  window.removeEventListener('resize', checkScreenSize);
});

async function handleLogout() {
  await authStore.logout();
  router.push({ name: 'admin-login' });
}
</script>

<style scoped>
.admin-layout {
  min-height: 100vh;
  display: flex;
  background: var(--bg-base);
}

/* ── Sidebar ──────────────────────────────────────────────────────────────── */
.admin-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  z-index: 40;
  width: 15rem;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

@media (min-width: 1024px) {
  .admin-sidebar {
    position: sticky;
    height: 100vh;
    flex-shrink: 0;
  }
}

/* Brand */
.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 1.125rem 1rem 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.10);
}

.sidebar-logo { flex-shrink: 0; }

.sidebar-brand-text {
  flex: 1;
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
}

.sidebar-brand-name {
  font-family: var(--font-display);
  font-size: 0.9375rem;
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.02em;
}

.sidebar-brand-sub {
  font-size: 0.65rem;
  color: rgba(255, 255, 255, 0.45);
  letter-spacing: 0.02em;
}

.sidebar-close-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.15);
  background: transparent;
  color: rgba(255, 255, 255, 0.55);
  cursor: pointer;
  flex-shrink: 0;
  transition: background var(--transition-fast);
}

.sidebar-close-btn:hover {
  background: rgba(255, 255, 255, 0.10);
}

/* Nav */
.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 0.75rem 0.625rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.sidebar-nav-group {
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
}

.sidebar-nav-label {
  font-size: 0.6rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.30);
  letter-spacing: 0.10em;
  text-transform: uppercase;
  padding: 0 0.75rem;
  margin-bottom: 0.2rem;
}

.sidebar-divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.08);
  margin: 0 0.5rem;
}

/* Footer */
.sidebar-footer {
  padding: 0.875rem 0.75rem;
  border-top: 1px solid rgba(255, 255, 255, 0.10);
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.sidebar-user {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.sidebar-avatar {
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  background: rgba(255, 215, 0, 0.20);
  color: var(--color-gold);
  font-size: var(--text-sm);
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.sidebar-user-info {
  flex: 1;
  min-width: 0;
}

.sidebar-user-name {
  font-size: var(--text-xs);
  font-weight: 600;
  color: rgba(255, 255, 255, 0.85);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sidebar-user-email {
  font-size: 0.65rem;
  color: rgba(255, 255, 255, 0.35);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sidebar-footer-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.role-badge {
  font-size: 0.65rem;
  font-weight: 700;
  background: rgba(255, 215, 0, 0.18);
  color: rgba(255, 215, 0, 0.90);
  border: 1px solid rgba(255, 215, 0, 0.25);
  border-radius: var(--radius-full);
  padding: 0.15rem 0.5rem;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.logout-btn {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  font-size: var(--text-xs);
  font-weight: 500;
  color: rgba(255, 255, 255, 0.40);
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 0.3rem 0.5rem;
  border-radius: var(--radius-sm);
  transition: color var(--transition-fast), background var(--transition-fast);
}

.logout-btn:hover {
  color: rgba(255, 255, 255, 0.80);
  background: rgba(255, 255, 255, 0.08);
}

/* Overlay */
.sidebar-overlay {
  position: fixed;
  inset: 0;
  z-index: 30;
  background: rgba(0, 0, 0, 0.50);
  backdrop-filter: blur(2px);
}

/* ── Content area ─────────────────────────────────────────────────────────── */
.admin-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 100vh;
}

/* ── Top bar ──────────────────────────────────────────────────────────────── */
.admin-topbar {
  position: sticky;
  top: 0;
  z-index: 20;
  background: var(--surface-raised);
  backdrop-filter: blur(24px) saturate(180%);
  -webkit-backdrop-filter: blur(24px) saturate(180%);
  border-bottom: 1px solid var(--border);
  box-shadow: var(--shadow-sm);
}

.topbar-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0 1.25rem;
  height: 3.5rem;
}

.topbar-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
}

.topbar-menu-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border-medium);
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
  transition: background var(--transition-fast), color var(--transition-fast);
  flex-shrink: 0;
}

.topbar-menu-btn:hover {
  background: var(--bg-elevated);
  color: var(--text-primary);
}

@media (min-width: 1024px) {
  .topbar-menu-btn { display: none; }
}

.topbar-title {
  min-width: 0;
}

.topbar-title-text {
  font-family: var(--font-display);
  font-size: var(--text-base);
  font-weight: 700;
  color: var(--text-primary);
  letter-spacing: -0.015em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.topbar-avatar {
  width: 1.875rem;
  height: 1.875rem;
  border-radius: 50%;
  background: var(--color-maroon-100);
  color: var(--color-maroon);
  font-size: var(--text-xs);
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.topbar-user {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.topbar-user-name {
  font-size: var(--text-sm);
  font-weight: 500;
  color: var(--text-secondary);
}

/* ── Mock banner ──────────────────────────────────────────────────────────── */
.mock-banner {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1.25rem;
  font-size: 0.72rem;
  font-weight: 500;
  background: rgba(217, 119, 6, 0.08);
  color: #d97706;
  border-bottom: 1px solid rgba(217, 119, 6, 0.15);
}


/* ── Page area ────────────────────────────────────────────────────────────── */
.admin-page {
  flex: 1;
  padding: 1.5rem 1.25rem;
  overflow: auto;
}

@media (min-width: 768px) {
  .admin-page {
    padding: 1.75rem 1.75rem;
  }
}

/* Page transition */
.page-enter-active, .page-leave-active {
  transition: opacity 180ms ease, transform 180ms ease;
}
.page-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.page-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

/* Slide left sidebar transition */
.slide-left-enter-active, .slide-left-leave-active {
  transition: transform 280ms cubic-bezier(0.4, 0, 0.2, 1), opacity 280ms ease;
}
.slide-left-enter-from {
  transform: translateX(-100%);
  opacity: 0;
}
.slide-left-leave-to {
  transform: translateX(-100%);
  opacity: 0;
}

/* Overlay transition */
.overlay-enter-active, .overlay-leave-active { transition: opacity 220ms ease; }
.overlay-enter-from, .overlay-leave-to { opacity: 0; }

@media (prefers-reduced-motion: reduce) {
  .slide-left-enter-active, .slide-left-leave-active,
  .overlay-enter-active, .overlay-leave-active,
  .page-enter-active, .page-leave-active {
    transition-duration: 1ms !important;
  }
}
</style>
