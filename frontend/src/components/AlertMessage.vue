<template>
  <Transition name="fade">
    <div
      v-if="message"
      class="alert-msg"
      :class="`alert-msg--${type}`"
      role="alert"
    >
      <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPath" />
      </svg>
      <span>{{ message }}</span>
    </div>
  </Transition>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  message: { type: String, default: '' },
  type:    { type: String, default: 'error' },
});

const iconPath = computed(() => ({
  error:   'M12 8v4m0 4h.01M12 20a8 8 0 100-16 8 8 0 000 16z',
  success: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  warning: 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
  info:    'M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z',
}[props.type] ?? 'M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z'));
</script>

<style scoped>
.alert-msg {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  padding: 0.7rem 1rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  border: 1px solid transparent;
  line-height: 1.5;
}

.alert-icon {
  width: 1.1rem;
  height: 1.1rem;
  flex-shrink: 0;
  margin-top: 0.1rem;
}

.alert-msg--error   { background: rgba(220,38,38,0.08);  color: #dc2626; border-color: rgba(220,38,38,0.18); }
.alert-msg--success { background: rgba(22,163,74,0.08);  color: #16a34a; border-color: rgba(22,163,74,0.18); }
.alert-msg--warning { background: rgba(217,119,6,0.08);  color: #d97706; border-color: rgba(217,119,6,0.18); }
.alert-msg--info    { background: rgba(59,130,246,0.08); color: #2563eb; border-color: rgba(59,130,246,0.18); }

:global(.dark) .alert-msg--error   { background: rgba(220,38,38,0.15);  color: #f87171; border-color: rgba(248,113,113,0.20); }
:global(.dark) .alert-msg--success { background: rgba(22,163,74,0.15);  color: #4ade80; border-color: rgba(74,222,128,0.20); }
:global(.dark) .alert-msg--warning { background: rgba(245,158,11,0.15); color: #fbbf24; border-color: rgba(251,191,36,0.20); }
:global(.dark) .alert-msg--info    { background: rgba(96,165,250,0.15); color: #60a5fa; border-color: rgba(96,165,250,0.20); }

.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
