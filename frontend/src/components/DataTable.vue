<template>
  <div class="data-table-wrap">
    <div class="data-table-scroll">
      <table class="data-table" role="table">
        <thead class="data-table-head">
          <tr>
            <th
              v-for="col in columns"
              :key="col.key"
              class="dt-th"
              scope="col"
            >{{ col.label }}</th>
            <th v-if="$slots.actions" class="dt-th dt-th--right" scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <!-- Loading skeleton -->
          <tr v-if="loading">
            <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="dt-td-center">
              <LoadingSpinner label="Loading…" />
            </td>
          </tr>

          <!-- Empty state -->
          <tr v-else-if="!rows.length">
            <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="dt-td-empty">
              <div class="empty-state">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>No records found.</span>
              </div>
            </td>
          </tr>

          <!-- Data rows -->
          <tr
            v-else
            v-for="row in rows"
            :key="row.id ?? row"
            class="dt-row"
          >
            <td
              v-for="col in columns"
              :key="col.key"
              class="dt-td"
            >
              <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                <span class="dt-cell-text">{{ row[col.key] ?? '—' }}</span>
              </slot>
            </td>
            <td v-if="$slots.actions" class="dt-td dt-td--right">
              <slot name="actions" :row="row" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import LoadingSpinner from './LoadingSpinner.vue';

defineProps({
  columns: { type: Array,   required: true },
  rows:    { type: Array,   default: () => [] },
  loading: { type: Boolean, default: false },
});
</script>

<style scoped>
.data-table-wrap {
  background: var(--surface-solid);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

:global(.dark) .data-table-wrap {
  background: var(--bg-elevated);
}

.data-table-scroll {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.data-table {
  width: 100%;
  min-width: 100%;
  border-collapse: collapse;
  font-size: var(--text-sm);
}

.data-table-head {
  background: var(--bg-sunken);
}

:global(.dark) .data-table-head {
  background: rgba(255, 255, 255, 0.04);
}

.dt-th {
  padding: 0.75rem 1rem;
  text-align: left;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-secondary);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  white-space: nowrap;
  border-bottom: 1px solid var(--border);
}

.dt-th--right {
  text-align: right;
}

.dt-row {
  border-top: 1px solid var(--border);
  transition: background var(--transition-fast);
}

.dt-row:hover {
  background: var(--bg-sunken);
}

:global(.dark) .dt-row:hover {
  background: rgba(255, 255, 255, 0.04);
}

.dt-td {
  padding: 0.75rem 1rem;
  color: var(--text-primary);
  vertical-align: middle;
}

.dt-td--right {
  text-align: right;
}

.dt-cell-text {
  color: var(--text-primary);
}

.dt-td-center {
  padding: 2.5rem 1rem;
  text-align: center;
}

.dt-td-empty {
  padding: 3rem 1rem;
  text-align: center;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  color: var(--text-tertiary);
  font-size: var(--text-sm);
}

.empty-icon {
  width: 2.5rem;
  height: 2.5rem;
  color: var(--text-tertiary);
}
</style>
