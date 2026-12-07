<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Examinations</h1>
        <p class="page-sub">Manage entrance examination records.</p>
      </div>
      <button @click="openCreate" class="pv-btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Examination
      </button>
    </div>

    <DataTable :columns="columns" :rows="rows" :loading="loading">
      <template #cell-status="{ value }">
        <StatusBadge :status="value" />
      </template>
      <template #cell-exam_date="{ value }">
        <span class="date-cell">{{ formatDate(value) }}</span>
      </template>
      <template #cell-results_release_at="{ value }">
        <span class="date-cell">{{ value ? formatDate(value) : '—' }}</span>
      </template>
      <template #actions="{ row }">
        <button @click="openEdit(row)" class="action-link action-link--edit">Edit</button>
      </template>
    </DataTable>

    <ModalDialog v-model="showModal" :title="editingId ? 'Edit Examination' : 'Add Examination'" size="lg">
      <form @submit.prevent="handleSave" class="modal-form">
        <div class="form-grid">
          <div>
            <label class="pv-form-label">Code *</label>
            <input v-model="form.code" class="pv-form-input" placeholder="PUPCET-YYYY-X" />
          </div>
          <div class="col-span-2">
            <label class="pv-form-label">Name *</label>
            <input v-model="form.name" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">School Year</label>
            <input v-model="form.school_year" class="pv-form-input" placeholder="2025-2026" />
          </div>
          <div>
            <label class="pv-form-label">Batch Number</label>
            <input v-model="form.batch_number" class="pv-form-input" placeholder="Batch A" />
          </div>
          <div>
            <label class="pv-form-label">Exam Date</label>
            <input v-model="form.exam_date" type="date" class="pv-form-input" />
          </div>
          <div>
            <label class="pv-form-label">Status</label>
            <select v-model="form.status" class="pv-form-input">
              <option value="draft">Draft</option>
              <option value="scheduled">Scheduled</option>
              <option value="published">Published</option>
              <option value="archived">Archived</option>
            </select>
          </div>
          <div class="col-span-2">
            <label class="pv-form-label">Description</label>
            <textarea v-model="form.description" class="pv-form-input" rows="2" style="resize:vertical;"></textarea>
          </div>
        </div>
        <AlertMessage v-if="formError" :message="formError" type="error" class="mt-2" />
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
import StatusBadge  from '@/components/StatusBadge.vue';
import examinationService from '@/services/examinationService';
import { formatDate } from '@/utils/helpers';

const columns = [
  { key: 'code',               label: 'Code' },
  { key: 'name',               label: 'Name' },
  { key: 'school_year',        label: 'School Year' },
  { key: 'exam_date',          label: 'Exam Date' },
  { key: 'results_release_at', label: 'Release Date' },
  { key: 'status',             label: 'Status' },
];

const rows    = ref([]);
const loading = ref(true);
const showModal = ref(false);
const saving    = ref(false);
const formError = ref('');
const editingId = ref(null);

const form = reactive({ code: '', name: '', school_year: '', batch_number: '', exam_date: '', status: 'draft', description: '' });

async function fetchData() {
  loading.value = true;
  try { rows.value = await examinationService.getAll(); }
  finally { loading.value = false; }
}

function openCreate() {
  editingId.value = null;
  Object.assign(form, { code: '', name: '', school_year: '', batch_number: '', exam_date: '', status: 'draft', description: '' });
  formError.value = '';
  showModal.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  Object.assign(form, row);
  formError.value = '';
  showModal.value = true;
}

async function handleSave() {
  formError.value = '';
  if (!form.code || !form.name) { formError.value = 'Code and name are required.'; return; }
  saving.value = true;
  try {
    if (editingId.value) {
      await examinationService.update(editingId.value, { ...form });
    } else {
      await examinationService.create({ ...form });
    }
    showModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--font-display); font-size: 1.375rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em; }
.page-sub { font-size: var(--text-sm); color: var(--text-secondary); margin-top: 0.1rem; }
.date-cell { font-size: var(--text-sm); color: var(--text-secondary); }
.action-link { font-size: var(--text-xs); font-weight: 600; background: transparent; border: none; cursor: pointer; padding: 0.25rem 0.4rem; border-radius: var(--radius-sm); transition: background var(--transition-fast); }
.action-link--edit { color: #2563eb; }
.action-link--edit:hover { background: rgba(37,99,235,0.08); }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.col-span-2 { grid-column: span 2; }
@media (max-width: 480px) { .form-grid { grid-template-columns: 1fr; } .col-span-2 { grid-column: span 1; } }
</style>
