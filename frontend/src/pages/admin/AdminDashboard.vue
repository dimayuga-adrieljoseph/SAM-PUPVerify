<template>
  <div class="dashboard">
    <div v-if="loading" class="dashboard-loading">
      <LoadingSpinner size="lg" label="Loading dashboard…" />
    </div>

    <template v-else>
      <!-- Page heading -->
      <div class="dash-header">
        <div>
          <h1 class="dash-title">Dashboard</h1>
          <p class="dash-subtitle">Overview of PUPVerify data and recent activity.</p>
        </div>
        <div class="dash-date">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
          </svg>
          <time :datetime="isoDate">{{ formattedDate }}</time>
        </div>
      </div>

      <!-- Stat cards -->
      <div class="stats-grid" role="list" aria-label="Summary statistics">
        <StatCard label="Total Applicants"  :value="stats.total_applicants"   icon="users"      color="maroon" />
        <StatCard label="Examinations"      :value="stats.total_examinations"  icon="clipboard"  color="blue" />
        <StatCard label="Passed"            :value="stats.passed_count"        icon="check"      color="green" />
        <StatCard label="Failed"            :value="stats.failed_count"        icon="x"          color="red" />
        <StatCard label="Pending"           :value="stats.pending_count"       icon="clock"      color="gold" />
        <StatCard label="On Hold"           :value="stats.on_hold_count"       icon="pause"      color="gray" />
      </div>

      <!-- Charts + Activity row -->
      <div class="dash-row">
        <!-- Results distribution -->
        <section class="dash-panel" aria-label="Results distribution">
          <h2 class="panel-title">Results Distribution</h2>
          <div class="chart-list" role="list">
            <div
              v-for="item in stats.results_by_status"
              :key="item.status"
              class="chart-item"
              role="listitem"
            >
              <div class="chart-item-header">
                <span class="chart-label">{{ STATUS_LABELS[item.status] ?? item.status }}</span>
                <span class="chart-value">{{ item.count }} <span class="chart-pct">({{ percent(item.count) }}%)</span></span>
              </div>
              <div class="chart-track" role="progressbar" :aria-valuenow="percent(item.count)" aria-valuemin="0" aria-valuemax="100">
                <div
                  class="chart-fill"
                  :class="barColorClass(item.status)"
                  :style="{ width: `${percent(item.count)}%` }"
                ></div>
              </div>
            </div>
          </div>
        </section>

        <!-- Recent activity -->
        <section class="dash-panel dash-panel--wide" aria-label="Recent activity">
          <div class="panel-header">
            <h2 class="panel-title">Recent Activity</h2>
            <RouterLink to="/admin/audit-logs" class="panel-link">View all →</RouterLink>
          </div>
          <div class="activity-list" role="list">
            <div
              v-for="log in stats.recent_activities"
              :key="log.id"
              class="activity-item"
              role="listitem"
            >
              <div class="activity-avatar" aria-hidden="true">
                {{ log.username?.[0]?.toUpperCase() ?? '?' }}
              </div>
              <div class="activity-content">
                <p class="activity-desc">{{ log.description }}</p>
                <p class="activity-meta">
                  <span>{{ log.username }}</span>
                  <span class="activity-dot" aria-hidden="true">·</span>
                  <time>{{ formatDateTime(log.created_at) }}</time>
                </p>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Quick links -->
      <section aria-label="Quick navigation">
        <h2 class="quick-links-title">Quick Access</h2>
        <div class="quick-links" role="list">
          <RouterLink
            v-for="link in quickLinks"
            :key="link.to"
            :to="link.to"
            class="quick-link glass-card"
            role="listitem"
          >
            <div class="quick-link-icon" aria-hidden="true">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="link.iconPath"/>
              </svg>
            </div>
            <span class="quick-link-label">{{ link.label }}</span>
            <svg class="quick-link-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
          </RouterLink>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import StatCard      from '@/components/StatCard.vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';
import dashboardService from '@/services/dashboardService';
import { STATUS_LABELS, formatDateTime } from '@/utils/helpers';

const loading = ref(true);
const stats   = ref({});

const totalResults = computed(() =>
  (stats.value.results_by_status ?? []).reduce((sum, r) => sum + r.count, 0),
);

function percent(count) {
  if (!totalResults.value) return 0;
  return Math.round((count / totalResults.value) * 100);
}

function barColorClass(status) {
  return { PASSED: 'fill-green', FAILED: 'fill-red', PENDING: 'fill-yellow', ON_HOLD: 'fill-gray' }[status] ?? 'fill-gray';
}

const isoDate      = computed(() => new Date().toISOString().split('T')[0]);
const formattedDate = computed(() =>
  new Intl.DateTimeFormat('en-PH', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }).format(new Date())
);

const quickLinks = [
  { to: '/admin/applicants',    label: 'Manage Applicants',   iconPath: 'M17 20h5v-2a4 4 0 00-5.293-3.773M15 20H7m8 0v-2a5 5 0 00-10 0v2m10 0H7m-5 0v-2a4 4 0 015.293-3.773M9 7a4 4 0 118 0 4 4 0 01-8 0z' },
  { to: '/admin/results',       label: 'Manage Results',      iconPath: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4' },
  { to: '/admin/announcements', label: 'Announcements',       iconPath: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9' },
  { to: '/admin/examinations',  label: 'Examinations',        iconPath: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2' },
];

onMounted(async () => {
  try { stats.value = await dashboardService.getStats(); }
  finally { loading.value = false; }
});
</script>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.dashboard-loading {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 16rem;
}

/* Header */
.dash-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.dash-title {
  font-family: var(--font-display);
  font-size: 1.5rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
}

.dash-subtitle {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  margin-top: 0.1rem;
}

.dash-date {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: var(--text-xs);
  color: var(--text-tertiary);
  font-weight: 500;
  flex-shrink: 0;
  margin-top: 0.2rem;
}

/* Stats grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.875rem;
}

@media (min-width: 768px) {
  .stats-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (min-width: 1280px) {
  .stats-grid { grid-template-columns: repeat(6, 1fr); }
}

/* Panels */
.dash-row {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 1024px) {
  .dash-row { grid-template-columns: 2fr 3fr; }
}

.dash-panel {
  background: var(--surface-solid);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  padding: 1.25rem;
  box-shadow: var(--shadow-sm);
}

:global(.dark) .dash-panel {
  background: var(--bg-elevated);
}

.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.125rem;
}

.panel-title {
  font-family: var(--font-display);
  font-size: var(--text-sm);
  font-weight: 700;
  color: var(--text-primary);
  letter-spacing: -0.01em;
  margin-bottom: 1.125rem;
}

.dash-panel--wide .panel-title {
  margin-bottom: 0;
}

.panel-link {
  font-size: var(--text-xs);
  font-weight: 600;
  color: var(--color-maroon);
  text-decoration: none;
  transition: opacity var(--transition-fast);
}

.panel-link:hover { opacity: 0.75; }

/* Chart */
.chart-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.chart-item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.4rem;
}

.chart-label {
  font-size: var(--text-xs);
  font-weight: 600;
  color: var(--text-secondary);
}

.chart-value {
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--text-primary);
}

.chart-pct {
  font-weight: 400;
  color: var(--text-tertiary);
}

.chart-track {
  height: 0.4rem;
  background: var(--bg-sunken);
  border-radius: var(--radius-full);
  overflow: hidden;
}

.chart-fill {
  height: 100%;
  border-radius: var(--radius-full);
  transition: width 600ms cubic-bezier(0.4, 0, 0.2, 1);
}

.fill-green  { background: #16a34a; }
.fill-red    { background: #dc2626; }
.fill-yellow { background: #d97706; }
.fill-gray   { background: var(--text-tertiary); }

:global(.dark) .fill-green  { background: #4ade80; }
:global(.dark) .fill-red    { background: #f87171; }
:global(.dark) .fill-yellow { background: #fbbf24; }

/* Activity */
.activity-list {
  display: flex;
  flex-direction: column;
  gap: 0;
}

.activity-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.75rem 0;
  border-top: 1px solid var(--border);
}

.activity-item:first-child { border-top: none; }

.activity-avatar {
  width: 2rem;
  height: 2rem;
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

:global(.dark) .activity-avatar {
  background: rgba(128,0,0,0.25);
  color: #f87171;
}

.activity-content { min-width: 0; }

.activity-desc {
  font-size: var(--text-sm);
  color: var(--text-primary);
  line-height: 1.4;
  margin-bottom: 0.15rem;
}

.activity-meta {
  font-size: var(--text-xs);
  color: var(--text-tertiary);
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.activity-dot { opacity: 0.5; }

/* Quick links */
.quick-links-title {
  font-family: var(--font-display);
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--text-tertiary);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 0.75rem;
}

.quick-links {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
}

@media (min-width: 768px) {
  .quick-links { grid-template-columns: repeat(4, 1fr); }
}

.quick-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem;
  text-decoration: none;
  transition: transform var(--transition-base), box-shadow var(--transition-base);
}

.quick-link:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.quick-link-icon {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: var(--radius-md);
  background: rgba(128,0,0,0.08);
  color: var(--color-maroon);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

:global(.dark) .quick-link-icon {
  background: rgba(128,0,0,0.20);
  color: #f87171;
}

.quick-link-label {
  flex: 1;
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--text-primary);
  min-width: 0;
  line-height: 1.3;
}

.quick-link-arrow {
  width: 1rem;
  height: 1rem;
  color: var(--text-tertiary);
  flex-shrink: 0;
  transition: transform var(--transition-fast);
}

.quick-link:hover .quick-link-arrow {
  transform: translateX(2px);
  color: var(--color-maroon);
}
</style>
