<template>
  <div class="check-page">
    <!-- Background -->
    <div class="check-bg" aria-hidden="true">
      <div class="check-orb check-orb-1"></div>
      <div class="check-orb check-orb-2"></div>
    </div>

    <div class="check-inner">
      <!-- Page header -->
      <header class="check-header">
        <div class="check-icon-wrap" aria-hidden="true">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
          </svg>
        </div>
        <h1 class="check-title">Check Your Results</h1>
        <p class="check-subtitle">Enter the details from your PUPCET admission slip to view your examination result.</p>
      </header>

      <!-- Form card -->
      <div class="form-card glass-form">
        <form @submit.prevent="handleSubmit" novalidate aria-label="Results verification form">

          <!-- Exam number -->
          <div class="field-group">
            <label for="exam-number" class="field-label">
              Examination Number
              <span class="field-required" aria-hidden="true">*</span>
            </label>
            <div class="field-input-wrap" :class="{ 'has-error': errors.examination_number }">
              <div class="field-icon" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
              </div>
              <input
                id="exam-number"
                v-model.trim="form.examination_number"
                type="text"
                placeholder="e.g. PUP-2025-00001"
                autocomplete="off"
                autocapitalize="characters"
                :aria-invalid="!!errors.examination_number"
                :aria-describedby="errors.examination_number ? 'exam-error' : undefined"
                class="field-input"
                :class="{ 'is-error': errors.examination_number }"
              />
            </div>
            <p v-if="errors.examination_number" id="exam-error" class="field-error" role="alert">
              <svg class="w-3 h-3 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
              </svg>
              {{ errors.examination_number }}
            </p>
          </div>

          <!-- Date of birth -->
          <div class="field-group">
            <label for="dob" class="field-label">
              Date of Birth
              <span class="field-required" aria-hidden="true">*</span>
            </label>
            <div class="field-input-wrap" :class="{ 'has-error': errors.date_of_birth }">
              <div class="field-icon" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
              </div>
              <input
                id="dob"
                v-model="form.date_of_birth"
                type="date"
                :max="todayStr"
                :aria-invalid="!!errors.date_of_birth"
                :aria-describedby="errors.date_of_birth ? 'dob-error' : undefined"
                class="field-input"
                :class="{ 'is-error': errors.date_of_birth }"
              />
            </div>
            <p v-if="errors.date_of_birth" id="dob-error" class="field-error" role="alert">
              <svg class="w-3 h-3 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
              </svg>
              {{ errors.date_of_birth }}
            </p>
          </div>

          <!-- API error -->
          <AlertMessage v-if="apiError" :message="apiError" type="error" class="mb-4" />

          <!-- Submit -->
          <button
            type="submit"
            :disabled="loading"
            class="submit-btn"
            :aria-busy="loading"
          >
            <Transition name="btn-content" mode="out-in">
              <span v-if="loading" key="loading" class="submit-loading">
                <LoadingSpinner size="sm" />
                Verifying…
              </span>
              <span v-else key="idle" class="submit-idle">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                    d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
                Check Results
              </span>
            </Transition>
          </button>
        </form>
      </div>

      <!-- Help note -->
      <div class="check-note check-note--info">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z"/>
        </svg>
        <div>
          <strong>Need help?</strong>
          Your Examination Number is printed on the upper portion of your PUPCET admission slip.
          Contact the Office of Admissions if you cannot locate it.
        </div>
      </div>

      <!-- Demo credentials -->
      <div class="check-note check-note--demo">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
        </svg>
        <div>
          <strong>Demo mode:</strong>
          Try exam number <code>PUP-2025-00001</code> with date of birth <code>2007-04-15</code>.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import AlertMessage  from '@/components/AlertMessage.vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';
import resultService from '@/services/resultService';

const router   = useRouter();
const loading  = ref(false);
const apiError = ref('');

const form = ref({ examination_number: '', date_of_birth: '' });
const errors = ref({ examination_number: '', date_of_birth: '' });

const todayStr = computed(() => new Date().toISOString().split('T')[0]);

function validate() {
  errors.value = { examination_number: '', date_of_birth: '' };
  let valid = true;
  if (!form.value.examination_number) {
    errors.value.examination_number = 'Examination number is required.';
    valid = false;
  }
  if (!form.value.date_of_birth) {
    errors.value.date_of_birth = 'Date of birth is required.';
    valid = false;
  }
  return valid;
}

async function handleSubmit() {
  apiError.value = '';
  if (!validate()) return;
  loading.value = true;
  try {
    const result = await resultService.checkResult(form.value);
    router.push({ name: 'results-display', state: { result } });
  } catch (err) {
    apiError.value = err?.response?.data?.message ?? 'No result found for the provided details. Please check your examination number and date of birth.';
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.check-page {
  min-height: calc(100vh - 3.75rem);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4rem 1.5rem;
  position: relative;
  overflow: hidden;
  background: var(--bg-base);
}

.check-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
}

.check-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(100px);
}

.check-orb-1 {
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(128,0,0,0.08) 0%, transparent 70%);
  top: -150px;
  right: -100px;
}

.check-orb-2 {
  width: 400px;
  height: 400px;
  background: radial-gradient(circle, rgba(255,215,0,0.05) 0%, transparent 70%);
  bottom: -100px;
  left: -100px;
}

.check-inner {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 28rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* Header */
.check-header {
  text-align: center;
  margin-bottom: 0.5rem;
}

.check-icon-wrap {
  width: 4rem;
  height: 4rem;
  border-radius: var(--radius-xl);
  background: rgba(128, 0, 0, 0.08);
  color: var(--color-maroon);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.25rem;
  box-shadow: 0 4px 16px rgba(128, 0, 0, 0.12);
}

:global(.dark) .check-icon-wrap {
  background: rgba(128, 0, 0, 0.20);
  color: #f87171;
}

.check-title {
  font-family: var(--font-display);
  font-size: 1.75rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
  margin-bottom: 0.5rem;
}

.check-subtitle {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  line-height: 1.6;
  max-width: 22rem;
  margin: 0 auto;
}

/* Form card */
.form-card {
  padding: 2rem;
}

/* Fields */
.field-group {
  margin-bottom: 1.25rem;
}

.field-group:last-of-type {
  margin-bottom: 1.5rem;
}

.field-label {
  display: block;
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--text-secondary);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  margin-bottom: 0.5rem;
}

.field-required {
  color: #dc2626;
  margin-left: 0.1em;
}

.field-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.field-icon {
  position: absolute;
  left: 0.875rem;
  color: var(--text-tertiary);
  pointer-events: none;
  display: flex;
  z-index: 1;
}

.field-input {
  width: 100%;
  padding: 0.7rem 0.875rem 0.7rem 2.5rem;
  font-size: var(--text-sm);
  font-family: var(--font-body);
  color: var(--text-primary);
  background: var(--surface-solid);
  border: 1.5px solid var(--border-medium);
  border-radius: var(--radius-lg);
  outline: none;
  transition: border-color 180ms ease, box-shadow 180ms ease;
}

:global(.dark) .field-input {
  background: var(--bg-elevated);
}

.field-input::placeholder {
  color: var(--text-tertiary);
}

.field-input:focus {
  border-color: var(--color-maroon);
  box-shadow: 0 0 0 3px rgba(128, 0, 0, 0.12);
}

.field-input.is-error {
  border-color: #dc2626;
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.10);
}

.field-error {
  font-size: var(--text-xs);
  color: #dc2626;
  margin-top: 0.4rem;
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

/* Submit */
.submit-btn {
  width: 100%;
  padding: 0.9rem 1.5rem;
  border-radius: var(--radius-xl);
  background: var(--color-maroon);
  color: #FFFFFF;
  font-size: var(--text-base);
  font-weight: 700;
  font-family: var(--font-body);
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 10px rgba(128, 0, 0, 0.25), 0 1px 3px rgba(128, 0, 0, 0.20);
  transition: background var(--transition-fast), box-shadow var(--transition-fast), transform var(--transition-fast);
}

.submit-btn:hover:not(:disabled) {
  background: var(--color-maroon-light);
  box-shadow: 0 4px 18px rgba(128, 0, 0, 0.35), 0 2px 6px rgba(128, 0, 0, 0.20);
  transform: translateY(-1px);
}

.submit-btn:active:not(:disabled) {
  transform: scale(0.98);
}

.submit-btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.submit-loading,
.submit-idle {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-content-enter-active, .btn-content-leave-active { transition: opacity 100ms ease; }
.btn-content-enter-from, .btn-content-leave-to { opacity: 0; }

/* Notes */
.check-note {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.9rem 1rem;
  border-radius: var(--radius-lg);
  font-size: var(--text-xs);
  line-height: 1.6;
  border: 1px solid transparent;
}

.check-note--info {
  background: rgba(37, 99, 235, 0.06);
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.15);
}

:global(.dark) .check-note--info {
  background: rgba(96, 165, 250, 0.10);
  color: #60a5fa;
  border-color: rgba(96, 165, 250, 0.20);
}

.check-note--demo {
  background: rgba(217, 119, 6, 0.06);
  color: #d97706;
  border-color: rgba(217, 119, 6, 0.15);
}

:global(.dark) .check-note--demo {
  background: rgba(245, 158, 11, 0.10);
  color: #fbbf24;
  border-color: rgba(251, 191, 36, 0.20);
}

.check-note code {
  font-family: 'SF Mono', 'Fira Code', monospace;
  font-size: 0.7rem;
  padding: 0.1em 0.4em;
  border-radius: 4px;
  background: currentColor;
  color: inherit;
  opacity: 0.8;
  mix-blend-mode: multiply;
}

:global(.dark) .check-note code {
  background: rgba(255, 255, 255, 0.12);
  mix-blend-mode: normal;
}

@media (prefers-reduced-motion: reduce) {
  .check-orb-1, .check-orb-2 { display: none; }
}
</style>
