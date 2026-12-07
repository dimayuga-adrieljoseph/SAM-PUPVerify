<template>
  <Teleport to="body">
    <Transition name="overlay">
      <div
        v-if="modelValue"
        class="modal-overlay"
        @click.self="$emit('update:modelValue', false)"
        role="dialog"
        :aria-label="title"
        aria-modal="true"
      >
        <Transition name="modal">
          <div
            v-if="modelValue"
            class="modal-container glass-modal"
            :class="widthClass"
          >
            <!-- Header -->
            <div class="modal-header">
              <h2 class="modal-title">{{ title }}</h2>
              <button
                @click="$emit('update:modelValue', false)"
                class="modal-close"
                aria-label="Close dialog"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Body -->
            <div class="modal-body">
              <slot />
            </div>

            <!-- Footer -->
            <div v-if="$slots.footer" class="modal-footer">
              <slot name="footer" />
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title:      { type: String,  default: '' },
  size:       { type: String,  default: 'md' },
});
defineEmits(['update:modelValue']);

const widthClass = computed(() => ({
  sm:  'modal--sm',
  md:  'modal--md',
  lg:  'modal--lg',
  xl:  'modal--xl',
}[props.size] ?? 'modal--md'));

// Trap scroll when open
watch(() => props.modelValue, (val) => {
  document.body.style.overflow = val ? 'hidden' : '';
});
onUnmounted(() => { document.body.style.overflow = ''; });
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba(0, 0, 0, 0.45);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
}

.modal-container {
  position: relative;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  overscroll-behavior: contain;
}

.modal--sm { max-width: 20rem; }
.modal--md { max-width: 32rem; }
.modal--lg { max-width: 48rem; }
.modal--xl { max-width: 64rem; }

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem 1rem;
  border-bottom: 1px solid var(--border);
}

.modal-title {
  font-family: var(--font-display);
  font-size: var(--text-base);
  font-weight: 700;
  color: var(--text-primary);
  letter-spacing: -0.01em;
}

.modal-close {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 50%;
  border: 1px solid var(--border);
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
  transition: background var(--transition-fast), color var(--transition-fast);
  flex-shrink: 0;
}

.modal-close:hover {
  background: var(--bg-sunken);
  color: var(--text-primary);
}

.modal-body {
  padding: 1.25rem 1.5rem;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.5rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--border);
}

/* Transitions */
.overlay-enter-active,
.overlay-leave-active {
  transition: opacity 220ms ease;
}
.overlay-enter-from,
.overlay-leave-to {
  opacity: 0;
}

.modal-enter-active {
  transition: opacity 220ms ease, transform 220ms cubic-bezier(0.34, 1.20, 0.64, 1);
}
.modal-leave-active {
  transition: opacity 180ms ease, transform 180ms ease;
}
.modal-enter-from {
  opacity: 0;
  transform: scale(0.95) translateY(10px);
}
.modal-leave-to {
  opacity: 0;
  transform: scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .overlay-enter-active, .overlay-leave-active,
  .modal-enter-active, .modal-leave-active {
    transition-duration: 1ms !important;
  }
}
</style>
