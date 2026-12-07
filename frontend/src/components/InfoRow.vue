<template>
  <div class="info-row">
    <span class="info-row-label">{{ label }}</span>
    <span
      class="info-row-value"
      :class="{ 'info-row-value--mono': mono }"
    >{{ value ?? '—' }}</span>
  </div>
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: null },
  mono:  { type: Boolean, default: false },
});
</script>

<style scoped>
.info-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  padding: 0.875rem 1.5rem;
  border-top: 1px solid var(--border);
}

.info-row:first-child {
  border-top: none;
}

.info-row-label {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  flex-shrink: 0;
  min-width: 10rem;
}

.info-row-value {
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--text-primary);
  text-align: right;
  word-break: break-word;
  min-width: 0;
}

.info-row-value--mono {
  font-family: 'SF Mono', 'Fira Code', 'Fira Mono', monospace;
  font-size: var(--text-xs);
  font-weight: 500;
  letter-spacing: 0.02em;
}
</style>
