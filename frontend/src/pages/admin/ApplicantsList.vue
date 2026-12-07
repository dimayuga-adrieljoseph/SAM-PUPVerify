<template>
  <div class="page">
    <!-- Page header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Applicants</h1>
        <p class="page-sub">Manage applicant records and information.</p>
      </div>
      <button @click="openCreate" class="pv-btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Applicant
      </button>
    </div>

    <!-- Search -->
    <div class="page-toolbar">
      <div class="search-wrap">
        <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
        </svg>
        <input
          v-model="search"
          type="search"
          placeholder="Search by name or exam number…"
          class="search-input"
          @input="onSearch"
          aria-label="Search applicants"
        />
      </div>
    </div>

    <!-- Table -->
    <DataTable :columns="columns" :rows="rows" :loading="loading">
      <template #cell-examination_number="{ value }">
        <code class="mono-cell">{{ value }}</code>
      </template>
      <template #cell-date_of_birth="{ value }">
        <span class="text-secondary">{{ formatDate(value) }}</span>
      </template>
      <template #cell-strand="{ value }">
        <span v-if="value" class="strand-badge">{{ value }}</span>
        <span v-else class="text-muted">—</span>
      </template>
      <template #actions="{ row }">
        <div class="row-actions">
          <button @click="openEdit(row)" class="action-link action-link--edit">Edit</button>
          <button @click="confirmDelete(row)" class="action-link action-link--delete">Delete</button>
        </div>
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

    <!-- Create / Edit modal -->
    <ModalDialog v-model="showModal" :title="editingId ? 'Edit Applicant' : 'Add Applicant'" size="lg">
      <form @submit.prevent="handleSave" class="modal-form">
        <div class="form-grid">
          <div>
            <label class="pv-form-label">Examination Number *</label>
            <input v-model="form.examination_number" class="pv-form-input" placeholder="PUP-YYYY-NNNNN" />
          </div>
          <div>
            <label class="pv-form-label">Date of Birth *</label>
            <input v-model="form.date_of_birth" type="date" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">Surname *</label>
            <input v-model="form.surname" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">First Name *</label>
            <input v-model="form.first_name" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">Middle Name</label>
            <input v-model="form.middle_name" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">Strand</label>
            <select v-model="form.strand" class="pv-form-input">
              <option value="">— Select —</option>
              <option>STEM</option><option>ABM</option><option>HUMSS</option>
              <option>GAS</option><option>TVL</option><option>Sports</option><option>Arts & Design</option>
            </select>
          </div>
          <div>
            <label class="pv-form-label">SHS School</label>
            <input v-model="form.shs_school" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">Email</label>
            <input v-model="form.email" type="email" class="pv-form-input" />
          </div>
        </div>
        <AlertMessage v-if="formError" :message="formError" type="error" class="mt-3" />
      </form>
      <template #footer>
        <button @click="showModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleSave" :disabled="saving" class="pv-btn-primary">
          {{ saving ? 'Saving…' : 'Save' }}
        </button>
      </template>
    </ModalDialog>

    <!-- Delete confirm -->
    <ModalDialog v-model="showDeleteModal" title="Delete Applicant" size="sm">
      <p class="delete-confirm-text">
        Are you sure you want to delete
        <strong>{{ deletingRow?.first_name }} {{ deletingRow?.surname }}</strong>?
        This action cannot be undone.
      </p>
      <AlertMessage v-if="formError" :message="formError" type="error" class="mt-3" />
      <template #footer>
        <button @click="showDeleteModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleDelete" :disabled="saving" class="pv-btn-danger">
          {{ saving ? 'Deleting…' : 'Delete' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import DataTable     from '@/components/DataTable.vue';
import PaginationBar from '@/components/PaginationBar.vue';
import ModalDialog   from '@/components/ModalDialog.vue';
import AlertMessage  from '@/components/AlertMessage.vue';
import applicantService from '@/services/applicantService';
import { formatDate } from '@/utils/helpers';

const columns = [
  { key: 'examination_number', label: 'Exam No.' },
  { key: 'surname',            label: 'Surname' },
  { key: 'first_name',         label: 'First Name' },
  { key: 'strand',             label: 'Strand' },
  { key: 'date_of_birth',      label: 'Date of Birth' },
];

const rows       = ref([]);
const loading    = ref(true);
const search     = ref('');
const pagination = reactive({ page: 1, perPage: 10, total: 0, last_page: 1 });

const showModal       = ref(false);
const showDeleteModal  = ref(false);
const saving          = ref(false);
const formError       = ref('');
const editingId       = ref(null);
const deletingRow     = ref(null);

const form = reactive({
  examination_number: '', date_of_birth: '', surname: '', first_name: '',
  middle_name: '', strand: '', shs_school: '', email: '',
});

async function fetchData() {
  loading.value = true;
  try {
    const res = await applicantService.getAll({ search: search.value, page: pagination.page });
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

function openCreate() {
  editingId.value = null;
  Object.assign(form, { examination_number: '', date_of_birth: '', surname: '', first_name: '', middle_name: '', strand: '', shs_school: '', email: '' });
  formError.value = '';
  showModal.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  Object.assign(form, row);
  formError.value = '';
  showModal.value = true;
}

function confirmDelete(row) {
  deletingRow.value = row;
  formError.value   = '';
  showDeleteModal.value = true;
}

async function handleSave() {
  formError.value = '';
  if (!form.examination_number || !form.surname || !form.first_name) {
    formError.value = 'Examination number, surname, and first name are required.';
    return;
  }
  saving.value = true;
  try {
    if (editingId.value) {
      await applicantService.update(editingId.value, { ...form });
    } else {
      await applicantService.create({ ...form });
    }
    showModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

async function handleDelete() {
  saving.value = true;
  try {
    await applicantService.delete(deletingRow.value.id);
    showDeleteModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }

.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.page-title {
  font-family: var(--font-display);
  font-size: 1.375rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.02em;
}

.page-sub {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  margin-top: 0.1rem;
}

.page-toolbar {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.search-wrap {
  position: relative;
  flex: 1;
  max-width: 20rem;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 1rem;
  height: 1rem;
  color: var(--text-tertiary);
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 0.6rem 0.875rem 0.6rem 2.25rem;
  font-size: var(--text-sm);
  font-family: var(--font-body);
  color: var(--text-primary);
  background: var(--surface-solid);
  border: 1px solid var(--border-medium);
  border-radius: var(--radius-lg);
  outline: none;
  transition: border-color 150ms ease, box-shadow 150ms ease;
}

:global(.dark) .search-input { background: var(--bg-elevated); }
.search-input::placeholder { color: var(--text-tertiary); }
.search-input:focus { border-color: var(--color-maroon); box-shadow: 0 0 0 3px rgba(128,0,0,0.10); }

.mono-cell {
  font-family: 'SF Mono', 'Fira Code', monospace;
  font-size: 0.75rem;
  color: var(--text-secondary);
  background: var(--bg-sunken);
  padding: 0.15em 0.4em;
  border-radius: 4px;
}

.text-secondary { color: var(--text-secondary); font-size: var(--text-sm); }
.text-muted { color: var(--text-tertiary); }

.strand-badge {
  font-size: 0.7rem;
  font-weight: 600;
  padding: 0.15em 0.5em;
  border-radius: var(--radius-full);
  background: rgba(37,99,235,0.08);
  color: #2563eb;
  border: 1px solid rgba(37,99,235,0.15);
}

:global(.dark) .strand-badge { background: rgba(96,165,250,0.12); color: #60a5fa; border-color: rgba(96,165,250,0.20); }

.row-actions { display: flex; gap: 0.75rem; justify-content: flex-end; }

.action-link {
  font-size: var(--text-xs);
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 0.25rem 0.4rem;
  border-radius: var(--radius-sm);
  transition: background var(--transition-fast), color var(--transition-fast);
}

.action-link--edit  { color: #2563eb; }
.action-link--edit:hover  { background: rgba(37,99,235,0.08); }
.action-link--delete { color: #dc2626; }
.action-link--delete:hover { background: rgba(220,38,38,0.08); }

.modal-form { }
.form-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
@media (min-width: 480px) { .form-grid { grid-template-columns: 1fr 1fr; } }

.delete-confirm-text {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  line-height: 1.6;
}
</style>
