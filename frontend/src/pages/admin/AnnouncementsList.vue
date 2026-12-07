<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Announcements</h1>
        <p class="page-sub">Create and manage public announcements.</p>
      </div>
      <button @click="openCreate" class="pv-btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        New Announcement
      </button>
    </div>

    <div v-if="loading" class="loading-wrap">
      <LoadingSpinner label="Loading announcements…" />
    </div>

    <div v-else class="announcements" role="list">
      <article
        v-for="item in items"
        :key="item.id"
        class="announcement-row"
        role="listitem"
      >
        <div class="announcement-body">
          <div class="announcement-meta">
            <span class="cat-badge" :class="`cat-${item.category}`">{{ item.category }}</span>
            <span v-if="item.is_pinned" class="pinned-badge">
              <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
              </svg>
              Pinned
            </span>
            <span class="pub-badge" :class="item.is_published ? 'pub-badge--published' : 'pub-badge--draft'">
              {{ item.is_published ? 'Published' : 'Draft' }}
            </span>
          </div>
          <h3 class="announcement-title">{{ item.title }}</h3>
          <p class="announcement-excerpt">{{ item.content }}</p>
          <p class="announcement-date">
            {{ item.published_at ? `Published ${formatDate(item.published_at)}` : 'Not published yet' }}
          </p>
        </div>
        <div class="announcement-actions">
          <button @click="openEdit(item)" class="pv-btn-secondary pv-btn-sm">Edit</button>
          <button
            @click="togglePublish(item)"
            :disabled="actionId === item.id"
            class="pub-toggle-btn"
            :class="item.is_published ? 'pub-toggle-btn--unpublish' : 'pub-toggle-btn--publish'"
          >{{ item.is_published ? 'Unpublish' : 'Publish' }}</button>
          <button @click="confirmDelete(item)" class="action-link action-link--delete">Delete</button>
        </div>
      </article>

      <div v-if="!items.length" class="empty-state">
        <svg class="w-10 h-10 text-tertiary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        No announcements found. Create your first one.
      </div>
    </div>

    <!-- Create / Edit modal -->
    <ModalDialog v-model="showModal" :title="editingId ? 'Edit Announcement' : 'New Announcement'" size="lg">
      <form class="modal-form">
        <div>
          <label class="pv-form-label">Title *</label>
          <input v-model="form.title" class="pv-form-input" />
        </div>
        <div>
          <label class="pv-form-label">Category</label>
          <select v-model="form.category" class="pv-form-input">
            <option value="general">General</option>
            <option value="schedule">Schedule</option>
            <option value="results">Results</option>
            <option value="important">Important</option>
          </select>
        </div>
        <div>
          <label class="pv-form-label">Content *</label>
          <textarea v-model="form.content" class="pv-form-input" rows="5" style="resize:vertical;"></textarea>
        </div>
        <label class="pin-toggle">
          <input v-model="form.is_pinned" type="checkbox" class="pin-checkbox" />
          <span>Pin this announcement to the top</span>
        </label>
        <AlertMessage v-if="formError" :message="formError" type="error" />
      </form>
      <template #footer>
        <button @click="showModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleSave" :disabled="saving" class="pv-btn-primary">{{ saving ? 'Saving…' : 'Save' }}</button>
      </template>
    </ModalDialog>

    <!-- Delete confirm -->
    <ModalDialog v-model="showDeleteModal" title="Delete Announcement" size="sm">
      <p class="delete-confirm-text">Delete <strong>{{ deletingItem?.title }}</strong>? This action cannot be undone.</p>
      <template #footer>
        <button @click="showDeleteModal = false" class="pv-btn-secondary">Cancel</button>
        <button @click="handleDelete" :disabled="saving" class="pv-btn-danger">{{ saving ? 'Deleting…' : 'Delete' }}</button>
      </template>
    </ModalDialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import ModalDialog    from '@/components/ModalDialog.vue';
import AlertMessage   from '@/components/AlertMessage.vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';
import announcementService from '@/services/announcementService';
import { formatDate } from '@/utils/helpers';

const items           = ref([]);
const loading         = ref(true);
const showModal       = ref(false);
const showDeleteModal = ref(false);
const saving          = ref(false);
const formError       = ref('');
const editingId       = ref(null);
const deletingItem    = ref(null);
const actionId        = ref(null);

const form = reactive({ title: '', content: '', category: 'general', is_pinned: false });

async function fetchData() {
  loading.value = true;
  try { items.value = await announcementService.getAll(); }
  finally { loading.value = false; }
}

function openCreate() {
  editingId.value = null;
  Object.assign(form, { title: '', content: '', category: 'general', is_pinned: false });
  formError.value = '';
  showModal.value = true;
}

function openEdit(item) {
  editingId.value = item.id;
  Object.assign(form, item);
  formError.value = '';
  showModal.value = true;
}

function confirmDelete(item) {
  deletingItem.value = item;
  showDeleteModal.value = true;
}

async function handleSave() {
  if (!form.title || !form.content) { formError.value = 'Title and content are required.'; return; }
  saving.value = true;
  try {
    if (editingId.value) { await announcementService.update(editingId.value, { ...form }); }
    else { await announcementService.create({ ...form }); }
    showModal.value = false;
    fetchData();
  } catch (e) {
    formError.value = e?.message ?? 'An error occurred.';
  } finally { saving.value = false; }
}

async function togglePublish(item) {
  actionId.value = item.id;
  try {
    if (item.is_published) { await announcementService.unpublish(item.id); }
    else { await announcementService.publish(item.id); }
    fetchData();
  } finally { actionId.value = null; }
}

async function handleDelete() {
  saving.value = true;
  try {
    await announcementService.delete(deletingItem.value.id);
    showDeleteModal.value = false;
    fetchData();
  } finally { saving.value = false; }
}

onMounted(fetchData);
</script>

<style scoped>
.page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
.page-title { font-family: var(--font-display); font-size: 1.375rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em; }
.page-sub { font-size: var(--text-sm); color: var(--text-secondary); margin-top: 0.1rem; }

.loading-wrap { display: flex; justify-content: center; padding: 4rem 0; }

.announcements { display: flex; flex-direction: column; gap: 0.75rem; }

.announcement-row {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 1.25rem;
  background: var(--surface-solid);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-sm);
  transition: box-shadow var(--transition-base);
}

:global(.dark) .announcement-row { background: var(--bg-elevated); }
.announcement-row:hover { box-shadow: var(--shadow-md); }

@media (min-width: 640px) {
  .announcement-row { flex-direction: row; align-items: flex-start; }
}

.announcement-body { flex: 1; min-width: 0; }

.announcement-meta { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.4rem; }

.cat-badge {
  font-size: 0.65rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase;
  padding: 0.15rem 0.5rem; border-radius: var(--radius-full); border: 1px solid transparent;
}
.cat-results   { background: rgba(22,163,74,0.10);  color: #15803d; border-color: rgba(22,163,74,0.20); }
.cat-schedule  { background: rgba(37,99,235,0.10);  color: #2563eb; border-color: rgba(37,99,235,0.20); }
.cat-important { background: rgba(128,0,0,0.10);    color: #800000; border-color: rgba(128,0,0,0.20); }
.cat-general   { background: rgba(99,99,110,0.10);  color: var(--text-secondary); border-color: var(--border-medium); }
:global(.dark) .cat-results  { background: rgba(74,222,128,0.10); color: #4ade80; }
:global(.dark) .cat-schedule { background: rgba(96,165,250,0.10); color: #60a5fa; }
:global(.dark) .cat-important{ background: rgba(248,113,113,0.10); color: #f87171; }

.pinned-badge {
  display: inline-flex; align-items: center; gap: 0.25rem;
  font-size: 0.65rem; font-weight: 600;
  color: #d97706; background: rgba(217,119,6,0.10); border: 1px solid rgba(217,119,6,0.18);
  border-radius: var(--radius-full); padding: 0.15rem 0.5rem;
}

.pub-badge {
  font-size: 0.65rem; font-weight: 600; letter-spacing: 0.03em;
  padding: 0.15rem 0.5rem; border-radius: var(--radius-full); border: 1px solid transparent;
}
.pub-badge--published { background: rgba(22,163,74,0.10); color: #15803d; border-color: rgba(22,163,74,0.20); }
.pub-badge--draft     { background: rgba(99,99,110,0.10); color: var(--text-tertiary); border-color: var(--border-medium); }

.announcement-title { font-size: var(--text-sm); font-weight: 700; color: var(--text-primary); margin-bottom: 0.3rem; line-height: 1.4; }
.announcement-excerpt { font-size: var(--text-xs); color: var(--text-secondary); line-height: 1.6; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 0.25rem; }
.announcement-date { font-size: 0.65rem; color: var(--text-tertiary); }

.announcement-actions { display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0; flex-wrap: wrap; }

.pv-btn-sm { padding: 0.35rem 0.65rem !important; font-size: var(--text-xs) !important; }

.pub-toggle-btn {
  font-size: var(--text-xs); font-weight: 600; padding: 0.35rem 0.65rem;
  border-radius: var(--radius-md); border: 1px solid transparent; cursor: pointer;
  transition: background var(--transition-fast), color var(--transition-fast);
}
.pub-toggle-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.pub-toggle-btn--publish   { background: rgba(22,163,74,0.10); color: #15803d; border-color: rgba(22,163,74,0.20); }
.pub-toggle-btn--publish:hover:not(:disabled)   { background: rgba(22,163,74,0.18); }
.pub-toggle-btn--unpublish { background: rgba(99,99,110,0.10); color: var(--text-secondary); border-color: var(--border-medium); }
.pub-toggle-btn--unpublish:hover:not(:disabled) { background: rgba(99,99,110,0.18); }

.action-link { font-size: var(--text-xs); font-weight: 600; background: transparent; border: none; cursor: pointer; padding: 0.25rem 0.4rem; border-radius: var(--radius-sm); transition: background var(--transition-fast); }
.action-link--delete { color: #dc2626; }
.action-link--delete:hover { background: rgba(220,38,38,0.08); }

.empty-state { text-align: center; padding: 4rem 2rem; color: var(--text-tertiary); font-size: var(--text-sm); display: flex; flex-direction: column; align-items: center; gap: 0.75rem; }
.text-tertiary { color: var(--text-tertiary); }

.modal-form { display: flex; flex-direction: column; gap: 1rem; }

.pin-toggle { display: flex; align-items: center; gap: 0.5rem; font-size: var(--text-sm); color: var(--text-secondary); cursor: pointer; }
.pin-checkbox { width: 1rem; height: 1rem; accent-color: var(--color-maroon); cursor: pointer; }

.delete-confirm-text { font-size: var(--text-sm); color: var(--text-secondary); line-height: 1.6; }
</style>
