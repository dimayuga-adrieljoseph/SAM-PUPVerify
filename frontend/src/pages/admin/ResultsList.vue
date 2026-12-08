<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Results</h1>
        <p class="page-sub">View and manage examination results.</p>
      </div>
      <div class="header-actions">
        <button @click="showBulkModal = true" class="pv-btn-secondary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
          </svg>
          Bulk Import
        </button>
        <button @click="openCreate" class="pv-btn-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
          </svg>
          Add Result
        </button>
      </div>
    </div>

    <!-- Filters -->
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
          aria-label="Search results"
        />
      </div>
      <select v-model="filterStatus" class="filter-select" @change="onSearch" aria-label="Filter by status">
        <option value="">All Statuses</option>
        <option value="PASSED">Passed</option>
        <option value="FAILED">Failed</option>
        <option value="PENDING">Pending</option>
        <option value="ON_HOLD">On Hold</option>
      </select>
    </div>

    <DataTable :columns="columns" :rows="filteredRows" :loading="loading">
      <template #cell-examination_number="{ value }">
        <code class="mono-cell">{{ value }}</code>
      </template>
      <template #cell-status="{ value }">
        <StatusBadge :status="value" />
      </template>
      <template #cell-pupcet_total_score="{ value }">
        <span class="score-cell">{{ value != null ? value : '—' }}</span>
      </template>
      <template #actions="{ row }">
        <button @click="openEdit(row)" class="action-link action-link--edit">Edit</button>
      </template>
    </DataTable>

    <!-- Edit / Add modal -->
    <ModalDialog v-model="showModal" :title="editingId ? 'Edit Result' : 'Add Result'" size="md">
      <form class="modal-form">
        <div v-if="!editingId">
          <label class="pv-form-label">Applicant *</label>
          <select v-model="form.applicant_id" class="pv-form-input">
            <option value="">— Select Applicant —</option>
            <option v-for="app in applicants" :key="app.id" :value="app.id">
              {{ app.examination_number }} – {{ app.first_name }} {{ app.surname }}
            </option>
          </select>
        </div>
        <div v-if="!editingId">
          <label class="pv-form-label">Examination *</label>
          <select v-model="form.examination_id" class="pv-form-input">
            <option value="">— Select Examination —</option>
            <option v-for="exam in examinations" :key="exam.id" :value="exam.id">
              {{ exam.code }} – {{ exam.name }}
            </option>
          </select>
        </div>
        <div>
          <label class="pv-form-label">Program</label>
          <select v-model="form.program_id" class="pv-form-input">
            <option value="">— None —</option>
            <option v-for="prog in programs" :key="prog.id" :value="prog.id">
              {{ prog.code }} – {{ prog.name }}
            </option>
          </select>
        </div>
        <div>
          <label class="pv-form-label">Status *</label>
          <select v-model="form.status" class="pv-form-input">
            <option value="PASSED">Passed</option>
            <option value="FAILED">Failed</option>
            <option value="PENDING">Pending</option>
            <option value="ON_HOLD">On Hold</option>
          </select>
        </div>
        <div>
          <label class="pv-form-label">PUPCET Score</label>
          <input v-model="form.pupcet_total_score" type="number" step="0.01" min="0" max="100" class="pv-form-input" placeholder="0.00" />
        </div>
        <div>
          <label class="pv-form-label">Remarks</label>
          <textarea v-model="form.remarks" class="pv-form-input" rows="3" style="resize:vertical;"></textarea>
        </div>
        <AlertMessage v-if="formError" :message="formError" type="error" />
      </form>
      <template #footer>
        <button @click="showModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleSave" :disabled="saving" class="pv-btn-primary">{{ saving ? 'Saving…' : 'Save' }}</button>
      </template>
    </ModalDialog>

    <!-- Bulk import modal -->
    <ModalDialog v-model="showBulkModal" title="Bulk Import Results" size="md">
      <div class="modal-form">
        <p class="modal-desc">
          Upload a CSV file containing examination results. Required columns:
          <code>examination_number, status</code> (optional: <code>examination_code, program_code, pupcet_total_score, remarks</code>).
        </p>
        <div v-if="examinations.length">
          <label class="pv-form-label">Default Examination (optional if CSV has examination_code)</label>
          <select v-model="selectedExamId" class="pv-form-input">
            <option value="">— Use examination_code column from CSV —</option>
            <option v-for="exam in examinations" :key="exam.id" :value="exam.id">
              {{ exam.code }} – {{ exam.name }}
            </option>
          </select>
        </div>
        <div class="upload-zone">
          <svg class="w-10 h-10 text-tertiary mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
          </svg>
          <p class="upload-label">
            {{ selectedCsvFile ? selectedCsvFile.name : 'Choose a CSV file to upload and import' }}
          </p>
          <input
            type="file"
            accept=".csv,text/csv"
            class="sr-only"
            id="csv-upload"
            aria-label="Upload CSV file"
            @change="onCsvFileSelected"
          />
          <label for="csv-upload" class="pv-btn-secondary" style="cursor:pointer; display:inline-flex; align-items:center; gap:.4rem;">
            Browse File
          </label>
        </div>
        <AlertMessage v-if="importError" :message="importError" type="error" />
        <AlertMessage v-if="importSuccess" :message="importSuccess" type="success" />
      </div>
      <template #footer>
        <button @click="showBulkModal = false" class="pv-btn-secondary">Close</button>
        <button @click="handleBulkImport" :disabled="!selectedCsvFile || importing" class="pv-btn-primary">
          {{ importing ? 'Importing…' : 'Upload & Import' }}
        </button>
      </template>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import DataTable    from '@/components/DataTable.vue';
import ModalDialog  from '@/components/ModalDialog.vue';
import AlertMessage from '@/components/AlertMessage.vue';
import StatusBadge  from '@/components/StatusBadge.vue';
import resultService from '@/services/resultService';
import examinationService from '@/services/examinationService';
import applicantService from '@/services/applicantService';
import api from '@/services/api';

const columns = [
  { key: 'examination_number', label: 'Exam No.' },
  { key: 'applicant_name',     label: 'Applicant' },
  { key: 'examination_name',   label: 'Examination' },
  { key: 'status',             label: 'Status' },
  { key: 'pupcet_total_score', label: 'Score' },
  { key: 'program_name',       label: 'Program' },
];

const rows            = ref([]);
const examinations    = ref([]);
const applicants      = ref([]);
const programs        = ref([]);
const loading         = ref(true);
const search          = ref('');
const filterStatus    = ref('');
const showModal       = ref(false);
const showBulkModal   = ref(false);
const saving          = ref(false);
const formError       = ref('');
const editingId       = ref(null);
const selectedCsvFile = ref(null);
const selectedExamId  = ref('');
const importing       = ref(false);
const importError     = ref('');
const importSuccess   = ref('');

const form = reactive({
  applicant_id: '',
  examination_id: '',
  program_id: '',
  status: 'PENDING',
  pupcet_total_score: '',
  remarks: '',
});

const filteredRows = computed(() => {
  let result = rows.value;
  if (search.value) {
    const q = search.value.toLowerCase();
    result = result.filter(r =>
      r.applicant_name?.toLowerCase().includes(q) ||
      r.examination_number?.toLowerCase().includes(q),
    );
  }
  if (filterStatus.value) {
    result = result.filter(r => r.status === filterStatus.value);
  }
  return result;
});

let searchTimer;
function onSearch() { clearTimeout(searchTimer); searchTimer = setTimeout(() => {}, 300); }

function openCreate() {
  editingId.value = null;
  Object.assign(form, {
    applicant_id: '',
    examination_id: examinations.value[0]?.id ?? '',
    program_id: '',
    status: 'PENDING',
    pupcet_total_score: '',
    remarks: '',
  });
  formError.value = '';
  showModal.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  Object.assign(form, {
    applicant_id: row.applicant_id ?? '',
    examination_id: row.examination_id ?? '',
    program_id: row.program_id ?? '',
    status: row.status,
    pupcet_total_score: row.pupcet_total_score ?? '',
    remarks: row.remarks ?? '',
  });
  formError.value = '';
  showModal.value = true;
}

async function handleSave() {
  formError.value = '';
  saving.value = true;
  try {
    const payload = {
      program_id: form.program_id !== '' ? Number(form.program_id) : null,
      status: form.status,
      pupcet_total_score: form.pupcet_total_score !== '' ? Number(form.pupcet_total_score) : null,
      remarks: form.remarks || null,
    };

    if (editingId.value) {
      await resultService.updateResult(editingId.value, payload);
    } else {
      if (!form.applicant_id || !form.examination_id) {
        formError.value = 'Applicant and examination are required.';
        return;
      }
      await resultService.createResult({
        applicant_id: Number(form.applicant_id),
        examination_id: Number(form.examination_id),
        ...payload,
      });
    }
    showModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

function onCsvFileSelected(event) {
  importError.value = '';
  importSuccess.value = '';
  selectedCsvFile.value = event.target.files?.[0] ?? null;
}

async function handleBulkImport() {
  if (!selectedCsvFile.value) return;
  importing.value = true;
  importError.value = '';
  importSuccess.value = '';
  try {
    const res = await resultService.importCsv(selectedCsvFile.value, selectedExamId.value || null);
    const summary = res.import;
    importSuccess.value = `Imported ${summary.imported_count} new, updated ${summary.updated_count}, failed ${summary.failed_count} (out of ${summary.total_rows} rows).`;
    selectedCsvFile.value = null;
    fetchData();
  } catch (e) {
    importError.value = e?.message ?? 'CSV import failed.';
  } finally {
    importing.value = false;
  }
}

async function fetchData() {
  loading.value = true;
  try {
    const [resultsData, examsData, applicantsRes, programsRes] = await Promise.all([
      resultService.getAllResults(),
      examinationService.getAll(),
      applicantService.getAll({ perPage: 100 }),
      api.get('/admin/programs').then((r) => r.data),
    ]);
    rows.value = resultsData;
    examinations.value = examsData;
    applicants.value = applicantsRes.data ?? [];
    programs.value = programsRes ?? [];
  } finally { loading.value = false; }
}

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }

.page-header {
  display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
}

.page-title {
  font-family: var(--font-display); font-size: 1.375rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em;
}

.page-sub { font-size: var(--text-sm); color: var(--text-secondary); margin-top: 0.1rem; }

.header-actions { display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; }

.page-toolbar { display: flex; gap: 0.75rem; flex-wrap: wrap; }

.search-wrap { position: relative; flex: 1; max-width: 20rem; }

.search-icon {
  position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%);
  width: 1rem; height: 1rem; color: var(--text-tertiary); pointer-events: none;
}

.search-input {
  width: 100%; padding: 0.6rem 0.875rem 0.6rem 2.25rem;
  font-size: var(--text-sm); font-family: var(--font-body); color: var(--text-primary);
  background: var(--surface-solid); border: 1px solid var(--border-medium);
  border-radius: var(--radius-lg); outline: none;
  transition: border-color 150ms ease, box-shadow 150ms ease;
}
:global(.dark) .search-input { background: var(--bg-elevated); }
.search-input::placeholder { color: var(--text-tertiary); }
.search-input:focus { border-color: var(--color-maroon); box-shadow: 0 0 0 3px rgba(128,0,0,0.10); }

.filter-select {
  padding: 0.6rem 0.875rem; font-size: var(--text-sm); font-family: var(--font-body);
  color: var(--text-primary); background: var(--surface-solid);
  border: 1px solid var(--border-medium); border-radius: var(--radius-lg); outline: none;
  transition: border-color 150ms ease, box-shadow 150ms ease; cursor: pointer;
}
:global(.dark) .filter-select { background: var(--bg-elevated); }
.filter-select:focus { border-color: var(--color-maroon); box-shadow: 0 0 0 3px rgba(128,0,0,0.10); }

.mono-cell {
  font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.75rem;
  color: var(--text-secondary); background: var(--bg-sunken); padding: 0.15em 0.4em; border-radius: 4px;
}

.score-cell { font-weight: 600; color: var(--text-primary); }

.action-link {
  font-size: var(--text-xs); font-weight: 600; background: transparent;
  border: none; cursor: pointer; padding: 0.25rem 0.4rem; border-radius: var(--radius-sm);
  transition: background var(--transition-fast), color var(--transition-fast);
}
.action-link--edit  { color: #2563eb; }
.action-link--edit:hover  { background: rgba(37,99,235,0.08); }

.modal-form { display: flex; flex-direction: column; gap: 1rem; }

.modal-desc {
  font-size: var(--text-sm); color: var(--text-secondary); line-height: 1.6; margin-bottom: 0.5rem;
}

.modal-desc code {
  font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.75rem;
  background: var(--bg-sunken); padding: 0.1em 0.4em; border-radius: 4px; color: var(--text-primary);
}

.upload-zone {
  border: 2px dashed var(--border-medium); border-radius: var(--radius-xl);
  padding: 2.5rem 1.5rem; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 0.75rem;
  transition: border-color var(--transition-fast);
}

.upload-zone:hover { border-color: var(--color-maroon); }

.text-tertiary { color: var(--text-tertiary); }

.upload-label { font-size: var(--text-sm); color: var(--text-secondary); }

.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
</style>
