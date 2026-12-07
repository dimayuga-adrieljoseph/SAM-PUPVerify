<template>
  <div class="loading-spinner" :class="{ 'loading-spinner--fullpage': fullPage }" role="status" :aria-label="label || 'Loading'">
    <svg
      class="spin-icon"
      :class="sizeClass"
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
      aria-hidden="true"
    >
      <circle class="track" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
      <path class="indicator" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
    </svg>
    <span v-if="label" class="loading-label">{{ label }}</span>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  label:    { type: String,  default: '' },
  size:     { type: String,  default: 'md' },
  fullPage: { type: Boolean, default: false },
});

const sizeClass = computed(() => ({
  xs: 'w-3 h-3',
  sm: 'w-4 h-4',
  md: 'w-6 h-6',
  lg: 'w-10 h-10',
  xl: 'w-14 h-14',
}[props.size] ?? 'w-6 h-6'));
</script>

<style scoped>
.loading-spinner {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.6rem;
}

.loading-spinner--fullpage {
  width: 100%;
  min-height: 240px;
}

.spin-icon {
  color: var(--color-maroon);
  animation: spin 0.9s linear infinite;
  flex-shrink: 0;
}

@media (prefers-reduced-motion: reduce) {
  .spin-icon { animation-duration: 2s; }
}

.track {
  opacity: 0.15;
}

.indicator {
  opacity: 0.80;
}

.loading-label {
  font-size: var(--text-sm);
  color: var(--text-secondary);
}
</style>
