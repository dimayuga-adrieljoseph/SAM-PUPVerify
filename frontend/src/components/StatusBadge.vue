<template>
  <span class="status-badge" :class="badgeClass" :aria-label="`Status: ${label}`">
    <span class="status-dot" :class="dotClass" aria-hidden="true"></span>
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { STATUS_LABELS } from '@/utils/helpers';

const props = defineProps({
  status: { type: String, required: true },
});

const label = computed(() => STATUS_LABELS[props.status] ?? props.status);

const badgeClass = computed(() => ({
  PASSED:  'badge-passed',
  FAILED:  'badge-failed',
  PENDING: 'badge-pending',
  ON_HOLD: 'badge-onhold',
  // exam statuses
  draft:      'badge-draft',
  scheduled:  'badge-scheduled',
  published:  'badge-published',
  archived:   'badge-archived',
}[props.status] ?? 'badge-onhold'));

const dotClass = computed(() => ({
  PASSED:    'dot-passed',
  FAILED:    'dot-failed',
  PENDING:   'dot-pending',
  ON_HOLD:   'dot-onhold',
  draft:     'dot-draft',
  scheduled: 'dot-scheduled',
  published: 'dot-published',
  archived:  'dot-archived',
}[props.status] ?? 'dot-onhold'));
</script>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.3em;
  padding: 0.22em 0.65em;
  border-radius: var(--radius-full);
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  border: 1px solid transparent;
  white-space: nowrap;
}

.status-dot {
  width: 0.4em;
  height: 0.4em;
  border-radius: 50%;
  flex-shrink: 0;
}

/* Result statuses */
.badge-passed   { background: rgba(22,163,74,0.10);  color: #15803d; border-color: rgba(22,163,74,0.20); }
.badge-failed   { background: rgba(220,38,38,0.10);  color: #dc2626; border-color: rgba(220,38,38,0.18); }
.badge-pending  { background: rgba(217,119,6,0.10);  color: #d97706; border-color: rgba(217,119,6,0.18); }
.badge-onhold   { background: rgba(99,99,110,0.10);  color: var(--text-secondary); border-color: var(--border-medium); }

.dot-passed   { background: #16a34a; }
.dot-failed   { background: #dc2626; }
.dot-pending  { background: #d97706; }
.dot-onhold   { background: var(--text-tertiary); }

/* Exam statuses */
.badge-draft     { background: rgba(99,99,110,0.10); color: var(--text-secondary); border-color: var(--border-medium); }
.badge-scheduled { background: rgba(59,130,246,0.10); color: #2563eb; border-color: rgba(59,130,246,0.20); }
.badge-published { background: rgba(22,163,74,0.10);  color: #15803d; border-color: rgba(22,163,74,0.20); }
.badge-archived  { background: rgba(217,119,6,0.10);  color: #d97706; border-color: rgba(217,119,6,0.18); }

.dot-draft     { background: var(--text-tertiary); }
.dot-scheduled { background: #3b82f6; }
.dot-published { background: #16a34a; }
.dot-archived  { background: #d97706; }

/* Dark mode adjustments */
:global(.dark) .badge-passed   { background: rgba(22,163,74,0.18);  color: #4ade80; border-color: rgba(74,222,128,0.25); }
:global(.dark) .badge-failed   { background: rgba(220,38,38,0.18);  color: #f87171; border-color: rgba(248,113,113,0.25); }
:global(.dark) .badge-pending  { background: rgba(245,158,11,0.18); color: #fbbf24; border-color: rgba(251,191,36,0.25); }
:global(.dark) .badge-scheduled { background: rgba(96,165,250,0.18); color: #60a5fa; border-color: rgba(96,165,250,0.25); }
:global(.dark) .badge-published { background: rgba(74,222,128,0.18); color: #4ade80; border-color: rgba(74,222,128,0.25); }
</style>
