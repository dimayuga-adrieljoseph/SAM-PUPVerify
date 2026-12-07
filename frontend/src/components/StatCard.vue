<template>
  <div class="stat-card glass-stat">
    <div class="stat-icon-wrap" :style="iconWrapStyle">
      <svg class="stat-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPath" />
      </svg>
    </div>
    <div class="stat-content">
      <div class="stat-value">
        <span v-if="value != null">{{ animatedValue }}</span>
        <span v-else class="stat-empty">—</span>
      </div>
      <div class="stat-label">{{ label }}</div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch, onMounted } from 'vue';

const props = defineProps({
  label:  { type: String,            required: true },
  value:  { type: [Number, String],  default: null },
  icon:   { type: String,            default: 'info' },
  color:  { type: String,            default: 'maroon' },
});

// Simple count-up animation
const displayValue = ref(0);
const animatedValue = computed(() => {
  if (typeof props.value === 'string') return props.value;
  return displayValue.value;
});

function animate(target) {
  if (typeof target !== 'number') return;
  const duration = 600;
  const start = performance.now();
  const from = 0;
  function step(now) {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    // ease-out cubic
    const eased = 1 - Math.pow(1 - progress, 3);
    displayValue.value = Math.round(from + (target - from) * eased);
    if (progress < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
}

onMounted(() => animate(props.value));
watch(() => props.value, (val) => animate(val));

const COLOR_MAP = {
  maroon:  { icon: '#800000', bg: 'rgba(128,0,0,0.08)' },
  gold:    { icon: '#d97706', bg: 'rgba(217,119,6,0.10)' },
  green:   { icon: '#16a34a', bg: 'rgba(22,163,74,0.10)' },
  red:     { icon: '#dc2626', bg: 'rgba(220,38,38,0.10)' },
  blue:    { icon: '#2563eb', bg: 'rgba(37,99,235,0.10)' },
  gray:    { icon: '#6e6e73', bg: 'rgba(99,99,110,0.10)' },
};

const colorConf = computed(() => COLOR_MAP[props.color] ?? COLOR_MAP.maroon);

const iconWrapStyle = computed(() => ({
  background: colorConf.value.bg,
  color: colorConf.value.icon,
}));

const ICONS = {
  users:     'M17 20h5v-2a4 4 0 00-5.293-3.773M15 20H7m8 0v-2a5 5 0 00-10 0v2m10 0H7m-5 0v-2a4 4 0 015.293-3.773M9 7a4 4 0 118 0 4 4 0 01-8 0z',
  check:     'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  x:         'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
  clock:     'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
  pause:     'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z',
  clipboard: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
  info:      'M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z',
};

const iconPath = computed(() => ICONS[props.icon] ?? ICONS.info);
</script>

<style scoped>
.stat-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.25rem;
}

.stat-icon-wrap {
  width: 2.75rem;
  height: 2.75rem;
  border-radius: var(--radius-lg);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: transform var(--transition-spring);
}

.stat-card:hover .stat-icon-wrap {
  transform: scale(1.08);
}

.stat-icon {
  width: 1.25rem;
  height: 1.25rem;
}

.stat-content {
  min-width: 0;
}

.stat-value {
  font-family: var(--font-display);
  font-size: 1.75rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.03em;
  line-height: 1;
  margin-bottom: 0.2rem;
}

.stat-empty {
  font-size: 1.5rem;
  color: var(--text-tertiary);
}

.stat-label {
  font-size: var(--text-xs);
  font-weight: 500;
  color: var(--text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
