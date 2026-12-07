<template>
  <div class="pagination">
    <span class="pagination-info" aria-live="polite">
      Showing {{ from }}–{{ to }} of {{ total }}
    </span>
    <div class="pagination-controls" role="navigation" aria-label="Pagination">
      <button
        class="page-btn"
        :disabled="page <= 1"
        @click="$emit('update:page', page - 1)"
        aria-label="Previous page"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        <span class="hidden sm:inline">Prev</span>
      </button>

      <span class="page-indicator" aria-current="page">
        {{ page }} / {{ lastPage }}
      </span>

      <button
        class="page-btn"
        :disabled="page >= lastPage"
        @click="$emit('update:page', page + 1)"
        aria-label="Next page"
      >
        <span class="hidden sm:inline">Next</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  page:     { type: Number, required: true },
  perPage:  { type: Number, default: 10 },
  total:    { type: Number, required: true },
  lastPage: { type: Number, required: true },
});
defineEmits(['update:page']);

const from = computed(() => Math.min((props.page - 1) * props.perPage + 1, props.total));
const to   = computed(() => Math.min(props.page * props.perPage, props.total));
</script>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 1rem;
  padding: 0.5rem 0;
  flex-wrap: wrap;
}

.pagination-info {
  font-size: var(--text-sm);
  color: var(--text-secondary);
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.page-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.4rem 0.75rem;
  border-radius: var(--radius-md);
  border: 1px solid var(--border-medium);
  background: transparent;
  color: var(--text-secondary);
  font-size: var(--text-sm);
  font-weight: 500;
  cursor: pointer;
  transition: background var(--transition-fast), color var(--transition-fast), border-color var(--transition-fast);
}

.page-btn:hover:not(:disabled) {
  background: var(--bg-elevated);
  color: var(--text-primary);
  border-color: var(--border-strong);
}

.page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.page-indicator {
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--text-primary);
  min-width: 3rem;
  text-align: center;
}
</style>
