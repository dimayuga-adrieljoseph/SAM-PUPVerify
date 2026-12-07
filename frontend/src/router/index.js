import { createRouter, createWebHistory } from 'vue-router';
import authService from '@/services/authService';

// ─── Public pages ─────────────────────────────────────────────────────────────
const LandingPage      = () => import('@/pages/public/LandingPage.vue');
const CheckResultsPage = () => import('@/pages/public/CheckResultsPage.vue');
const ResultsDisplay   = () => import('@/pages/public/ResultsDisplay.vue');

// ─── Admin pages ──────────────────────────────────────────────────────────────
const AdminLogin       = () => import('@/pages/admin/AdminLogin.vue');
const AdminDashboard   = () => import('@/pages/admin/AdminDashboard.vue');
const ApplicantsList   = () => import('@/pages/admin/ApplicantsList.vue');
const ExaminationsList = () => import('@/pages/admin/ExaminationsList.vue');
const ResultsList      = () => import('@/pages/admin/ResultsList.vue');
const AnnouncementsList = () => import('@/pages/admin/AnnouncementsList.vue');
const AuditLogs        = () => import('@/pages/admin/AuditLogs.vue');
const UserManagement   = () => import('@/pages/admin/UserManagement.vue');

// ─── Layouts ──────────────────────────────────────────────────────────────────
const PublicLayout = () => import('@/layouts/PublicLayout.vue');
const AdminLayout  = () => import('@/layouts/AdminLayout.vue');

const routes = [
  {
    path: '/',
    component: PublicLayout,
    children: [
      { path: '',          name: 'home',           component: LandingPage },
      { path: 'check',     name: 'check-results',  component: CheckResultsPage },
      { path: 'results',   name: 'results-display', component: ResultsDisplay },
    ],
  },
  {
    path: '/admin/login',
    name: 'admin-login',
    component: AdminLogin,
    meta: { guestOnly: true },
  },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '',              redirect: { name: 'admin-dashboard' } },
      { path: 'dashboard',     name: 'admin-dashboard',     component: AdminDashboard },
      { path: 'applicants',    name: 'admin-applicants',    component: ApplicantsList },
      { path: 'examinations',  name: 'admin-examinations',  component: ExaminationsList },
      { path: 'results',       name: 'admin-results',       component: ResultsList },
      { path: 'announcements', name: 'admin-announcements', component: AnnouncementsList },
      { path: 'audit-logs',    name: 'admin-audit-logs',    component: AuditLogs },
      { path: 'users',         name: 'admin-users',         component: UserManagement },
    ],
  },
  // Catch-all
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    return savedPosition || { top: 0 };
  },
});

// Navigation guards
router.beforeEach((to) => {
  const authenticated = authService.isAuthenticated();

  if (to.meta.requiresAuth && !authenticated) {
    return { name: 'admin-login', query: { redirect: to.fullPath } };
  }
  if (to.meta.guestOnly && authenticated) {
    return { name: 'admin-dashboard' };
  }
});

export default router;
