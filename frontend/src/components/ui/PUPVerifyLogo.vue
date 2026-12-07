<template>
  <!-- PUPVerify wordmark logo -->
  <div class="pv-logo" :class="[`pv-logo--${variant}`, small ? 'pv-logo--small' : '']">
    <div class="pv-logo__icon" aria-hidden="true">
      <!-- Shield with "PV" monogram -->
      <svg :width="iconSize" :height="iconSize" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
          :fill="iconFill" />
        <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
          fill="none" stroke="rgba(255,215,0,0.4)" stroke-width="1.5" />
        <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans', 'Inter', sans-serif"
          font-size="11" font-weight="800" fill="#FFD700" letter-spacing="-0.5">PV</text>
      </svg>
    </div>
    <div v-if="!iconOnly" class="pv-logo__text">
      <span class="pv-logo__name">PUPVerify</span>
      <span v-if="showTagline" class="pv-logo__tagline">{{ tagline }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant:     { type: String, default: 'light' },   // 'light' | 'dark' | 'maroon'
  small:       { type: Boolean, default: false },
  iconOnly:    { type: Boolean, default: false },
  showTagline: { type: Boolean, default: false },
  tagline:     { type: String,  default: 'Admin Portal' },
});

const iconSize = computed(() => props.small ? 28 : 36);

const iconFill = computed(() => ({
  light:  '#800000',
  dark:   '#800000',
  maroon: '#6b0000',
}[props.variant] ?? '#800000'));
</script>

<style scoped>
.pv-logo {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  text-decoration: none;
  flex-shrink: 0;
}

.pv-logo__icon {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.pv-logo__text {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.pv-logo__name {
  font-family: var(--font-display);
  font-size: 1.0625rem;
  font-weight: 800;
  letter-spacing: -0.025em;
  color: var(--text-primary);
}

.pv-logo--maroon .pv-logo__name {
  color: #FFFFFF;
}

.pv-logo__tagline {
  font-size: 0.65rem;
  font-weight: 500;
  color: var(--text-tertiary);
  letter-spacing: 0.03em;
}

.pv-logo--maroon .pv-logo__tagline {
  color: rgba(255, 255, 255, 0.55);
}

.pv-logo--small .pv-logo__name {
  font-size: 0.9375rem;
}
</style>
