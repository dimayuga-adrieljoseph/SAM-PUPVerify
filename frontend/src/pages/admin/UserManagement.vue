<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-sub">Manage administrator accounts and roles.</p>
      </div>
      <button @click="openCreate" class="pv-btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add User
      </button>
    </div>

    <DataTable :columns="columns" :rows="rows" :loading="loading">
      <template #cell-role="{ value }">
        <span class="role-chip" :class="`role-${value}`">{{ ROLE_LABELS[value] ?? value }}</span>
      </template>
      <template #cell-is_active="{ value }">
        <span class="active-chip" :class="value ? 'active-chip--active' : 'active-chip--inactive'">
          {{ value ? 'Active' : 'Inactive' }}
        </span>
      </template>
      <template #cell-last_login_at="{ value }">
        <span class="date-cell">{{ value ? formatDateTime(value) : '—' }}</span>
      </template>
      <template #actions="{ row }">
        <div class="row-actions">
          <button @click="openEdit(row)" class="action-link action-link--edit">Edit</button>
          <button @click="handleToggle(row)" class="action-link" :class="row.is_active ? 'action-link--warn' : 'action-link--activate'">
            {{ row.is_active ? 'Deactivate' : 'Activate' }}
          </button>
        </div>
      </template>
    </DataTable>

    <ModalDialog v-model="showModal" :title="editingId ? 'Edit User' : 'Add User'" size="md">
      <form class="modal-form">
        <div>
          <label class="pv-form-label">Full Name *</label>
          <input v-model="form.name" class="pv-form-input" />
        </div>
        <div>
          <label class="pv-form-label">Email *</label>
          <input v-model="form.email" type="email" class="pv-form-input" />
        </div>
        <div>
          <label class="pv-form-label">Role *</label>
          <select v-model="form.role" class="pv-form-input">
            <option value="super_admin">Super Admin</option>
            <option value="admin">Admin</option>
            <option value="staff">Staff</option>
          </select>
        </div>
        <div v-if="!editingId">
          <label class="pv-form-label">Password *</label>
          <input v-model="form.password" type="password" class="pv-form-input" placeholder="Set initial password" />
        </div>
        <AlertMessage v-if="formError" :message="formError" type="error" />
      </form>
      <template #footer>
        <button @click="showModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleSave" :disabled="saving" class="pv-btn-primary">{{ saving ? 'Saving…' : 'Save' }}</button>
      </template>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import DataTable    from '@/components/DataTable.vue';
import ModalDialog  from '@/components/ModalDialog.vue';
import AlertMessage from '@/components/AlertMessage.vue';
import userService  from '@/services/userService';
import { formatDateTime, ROLE_LABELS } from '@/utils/helpers';

const columns = [
  { key: 'name',          label: 'Name' },
  { key: 'email',         label: 'Email' },
  { key: 'role',          label: 'Role' },
  { key: 'is_active',     label: 'Status' },
  { key: 'last_login_at', label: 'Last Login' },
];

const rows      = ref([]);
const loading   = ref(true);
const showModal = ref(false);
const saving    = ref(false);
const formError = ref('');
const editingId = ref(null);

const form = reactive({ name: '', email: '', role: 'admin', password: '' });

async function fetchData() {
  loading.value = true;
  try { rows.value = await userService.getAll(); }
  finally { loading.value = false; }
}

function openCreate() {
  editingId.value = null;
  Object.assign(form, { name: '', email: '', role: 'admin', password: '' });
  formError.value = '';
  showModal.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  Object.assign(form, { name: row.name, email: row.email, role: row.role });
  formError.value = '';
  showModal.value = true;
}

async function handleSave() {
  formError.value = '';
  if (!form.name || !form.email) { formError.value = 'Name and email are required.'; return; }
  if (!editingId.value && (!form.password || form.password.length < 8)) {
    formError.value = 'Password must be at least 8 characters.';
    return;
  }
  saving.value = true;
  try {
    if (editingId.value) {
      await userService.update(editingId.value, { name: form.name, email: form.email, role: form.role });
    } else {
      await userService.create({ name: form.name, email: form.email, role: form.role, password: form.password });
    }
    showModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

async function handleToggle(row) {
  try {
    await userService.toggleActive(row.id);
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'Unable to update account status.';
  }
}

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--font-display); font-size: 1.375rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em; }
.page-sub { font-size: var(--text-sm); color: var(--text-secondary); margin-top: 0.1rem; }

.role-chip {
  font-size: 0.7rem; font-weight: 600; padding: 0.15em 0.5em;
  border-radius: var(--radius-full); border: 1px solid transparent;
}
.role-super_admin { background: rgba(128,0,0,0.10); color: #800000; border-color: rgba(128,0,0,0.18); }
.role-admin       { background: rgba(37,99,235,0.10); color: #2563eb; border-color: rgba(37,99,235,0.18); }
.role-staff       { background: rgba(99,99,110,0.10); color: var(--text-secondary); border-color: var(--border-medium); }
:global(.dark) .role-super_admin { background: rgba(248,113,113,0.12); color: #f87171; border-color: rgba(248,113,113,0.20); }
:global(.dark) .role-admin       { background: rgba(96,165,250,0.12);  color: #60a5fa; border-color: rgba(96,165,250,0.20); }

.active-chip { font-size: 0.7rem; font-weight: 600; padding: 0.15em 0.5em; border-radius: var(--radius-full); border: 1px solid transparent; }
.active-chip--active   { background: rgba(22,163,74,0.10); color: #15803d; border-color: rgba(22,163,74,0.18); }
.active-chip--inactive { background: rgba(99,99,110,0.10); color: var(--text-tertiary); border-color: var(--border-medium); }
:global(.dark) .active-chip--active { background: rgba(74,222,128,0.12); color: #4ade80; border-color: rgba(74,222,128,0.20); }

.date-cell { font-size: var(--text-xs); color: var(--text-secondary); white-space: nowrap; }

.row-actions { display: flex; gap: 0.75rem; justify-content: flex-end; }
.action-link { font-size: var(--text-xs); font-weight: 600; background: transparent; border: none; cursor: pointer; padding: 0.25rem 0.4rem; border-radius: var(--radius-sm); transition: background var(--transition-fast); }
.action-link--edit     { color: #2563eb; }
.action-link--edit:hover     { background: rgba(37,99,235,0.08); }
.action-link--warn     { color: #d97706; }
.action-link--warn:hover     { background: rgba(217,119,6,0.08); }
.action-link--activate { color: #16a34a; }
.action-link--activate:hover { background: rgba(22,163,74,0.08); }

.modal-form { display: flex; flex-direction: column; gap: 1rem; }
</style>
