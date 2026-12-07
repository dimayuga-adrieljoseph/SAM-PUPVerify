<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Audit Logs</h1>
        <p class="page-sub">System activity and administrative action history.</p>
      </div>
    </div>

    <div class="page-toolbar">
      <div class="search-wrap">
        <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
        </svg>
        <input
          v-model="search"
          type="search"
          placeholder="Search by user, action, or module…"
          class="search-input"
          @input="onSearch"
          aria-label="Search audit logs"
        />
      </div>
    </div>

    <DataTable :columns="columns" :rows="rows" :loading="loading">
      <template #cell-action_type="{ value }">
        <code class="action-code">{{ value }}</code>
      </template>
      <template #cell-user_role="{ value }">
        <span class="role-chip" :class="`role-${value}`">{{ ROLE_LABELS[value] ?? value }}</span>
      </template>
      <template #cell-created_at="{ value }">
        <span class="date-cell">{{ formatDateTime(value) }}</span>
      </template>
    </DataTable>

    <PaginationBar
      v-if="pagination.total > 0"
      :page="pagination.page"
      :per-page="pagination.perPage"
      :total="pagination.total"
      :last-page="pagination.last_page"
      @update:page="goToPage"
    />
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import DataTable     from '@/components/DataTable.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import auditLogService from '@/services/auditLogService';
import { formatDateTime, ROLE_LABELS } from '@/utils/helpers';

const columns = [
  { key: 'created_at',   label: 'Timestamp' },
  { key: 'username',     label: 'User' },
  { key: 'user_role',    label: 'Role' },
  { key: 'module_name',  label: 'Module' },
  { key: 'action_type',  label: 'Action' },
  { key: 'description',  label: 'Description' },
  { key: 'ip_address',   label: 'IP Address' },
];

const rows       = ref([]);
const loading    = ref(true);
const search     = ref('');
const pagination = reactive({ page: 1, perPage: 10, total: 0, last_page: 1 });

async function fetchData() {
  loading.value = true;
  try {
    const res = await auditLogService.getAll({ search: search.value, page: pagination.page });
    rows.value = res.data;
    Object.assign(pagination, { total: res.total, last_page: res.last_page });
  } finally { loading.value = false; }
}

let searchTimer;
function onSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { pagination.page = 1; fetchData(); }, 400);
}

function goToPage(p) { pagination.page = p; fetchData(); }

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--font-display); font-size: 1.375rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em; }
.page-sub { font-size: var(--text-sm); color: var(--text-secondary); margin-top: 0.1rem; }

.page-toolbar { display: flex; gap: 0.75rem; }
.search-wrap { position: relative; flex: 1; max-width: 20rem; }
.search-icon { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); width: 1rem; height: 1rem; color: var(--text-tertiary); pointer-events: none; }
.search-input {
  width: 100%; padding: 0.6rem 0.875rem 0.6rem 2.25rem; font-size: var(--text-sm); font-family: var(--font-body);
  color: var(--text-primary); background: var(--surface-solid); border: 1px solid var(--border-medium);
  border-radius: var(--radius-lg); outline: none; transition: border-color 150ms ease, box-shadow 150ms ease;
}
:global(.dark) .search-input { background: var(--bg-elevated); }
.search-input::placeholder { color: var(--text-tertiary); }
.search-input:focus { border-color: var(--color-maroon); box-shadow: 0 0 0 3px rgba(128,0,0,0.10); }

.action-code {
  font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.7rem;
  padding: 0.15em 0.4em; border-radius: 4px;
  background: rgba(99,99,110,0.10); color: var(--text-secondary);
}

.role-chip {
  font-size: 0.7rem; font-weight: 600; padding: 0.15em 0.5em;
  border-radius: var(--radius-full); border: 1px solid transparent;
}
.role-super_admin { background: rgba(128,0,0,0.10); color: #800000; border-color: rgba(128,0,0,0.18); }
.role-admin       { background: rgba(37,99,235,0.10); color: #2563eb; border-color: rgba(37,99,235,0.18); }
.role-staff       { background: rgba(99,99,110,0.10); color: var(--text-secondary); border-color: var(--border-medium); }

:global(.dark) .role-super_admin { background: rgba(248,113,113,0.12); color: #f87171; border-color: rgba(248,113,113,0.20); }
:global(.dark) .role-admin       { background: rgba(96,165,250,0.12);  color: #60a5fa; border-color: rgba(96,165,250,0.20); }

.date-cell { font-size: var(--text-xs); color: var(--text-secondary); white-space: nowrap; }
</style>
