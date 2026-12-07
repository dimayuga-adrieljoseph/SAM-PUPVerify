<template>
  <div class="results-page">
    <!-- Background -->
    <div class="results-bg" aria-hidden="true">
      <div class="results-orb" :class="bgOrbClass"></div>
    </div>

    <div class="results-inner">
      <!-- No data guard -->
      <div v-if="!result" class="no-result">
        <div class="no-result-icon" aria-hidden="true">
          <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
          </svg>
        </div>
        <h2 class="no-result-title">No result to display</h2>
        <p class="no-result-desc">Please check your examination number and date of birth, then try again.</p>
        <RouterLink to="/check" class="back-link">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
          </svg>
          Back to Results Checker
        </RouterLink>
      </div>

      <template v-else>
        <!-- Result card -->
        <div class="result-card glass-form" role="main" aria-label="Examination result">

          <!-- Status banner -->
          <div class="result-banner" :class="bannerClass" role="status" :aria-label="`Result status: ${STATUS_LABELS[result.result?.status]}`">
            <div class="banner-icon" aria-hidden="true">
              <component :is="statusIconComponent" class="w-8 h-8" />
            </div>
            <div class="banner-status">{{ STATUS_LABELS[result.result?.status] ?? result.result?.status }}</div>
            <p class="banner-message">{{ statusMessage }}</p>
          </div>

          <!-- Applicant & exam info -->
          <section class="result-section" aria-label="Applicant information">
            <InfoRow label="Applicant Name"     :value="result.applicant?.full_name" />
            <InfoRow label="Examination Number" :value="result.applicant?.examination_number" :mono="true" />
            <InfoRow label="Examination"        :value="result.examination?.name" />
            <InfoRow label="School Year"        :value="result.examination?.school_year" />
            <InfoRow
              v-if="result.result?.pupcet_total_score != null"
              label="PUPCET Score"
              :value="String(result.result.pupcet_total_score)"
            />
          </section>

          <!-- Program info (PASSED only) -->
          <section v-if="result.program" class="result-section result-section--program" aria-label="Qualified program">
            <div class="program-header">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
              </svg>
              <span>Qualified Program</span>
            </div>
            <InfoRow label="Program"  :value="`${result.program.code} – ${result.program.name}`" />
            <InfoRow label="College"  :value="result.program.college" />
            <InfoRow label="Campus"   :value="result.program.campus" />
          </section>

          <!-- Remarks -->
          <section v-if="result.result?.remarks" class="result-section" aria-label="Additional remarks">
            <InfoRow label="Remarks" :value="result.result.remarks" />
          </section>
        </div>

        <!-- Instructions panel -->
        <div
          v-if="additionalInstructions"
          class="instructions-panel"
          :class="instructionClass"
          role="complementary"
          :aria-label="instructionHeading"
        >
          <div class="instructions-header">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M13 16h-1v-4h-1m1-4h.01M12 20a8 8 0 100-16 8 8 0 000 16z"/>
            </svg>
            <strong>{{ instructionHeading }}</strong>
          </div>
          <p>{{ additionalInstructions }}</p>
        </div>

        <!-- Privacy notice -->
        <div class="privacy-notice" role="note">
          <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          This result is for your personal reference only. Do not share this page link with others.
        </div>

        <!-- Actions -->
        <div class="result-actions">
          <button @click="printPage" class="action-btn action-btn--secondary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 17h2a2 2 0 002-2v-5a2 2 0 00-2-2H5a2 2 0 00-2 2v5a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print Result
          </button>
          <RouterLink to="/check" class="action-btn action-btn--primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Check Another Result
          </RouterLink>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, h } from 'vue';
import { RouterLink } from 'vue-router';
import InfoRow from '@/components/InfoRow.vue';
import { STATUS_LABELS } from '@/utils/helpers';

const result = history.state?.result ?? null;

function printPage() { window.print(); }

// SVG icon components for each status
const PassIcon = {
  render: () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' },
    [h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' })])
};
const FailIcon = {
  render: () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' },
    [h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z' })])
};
const ClockIcon = {
  render: () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' },
    [h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z' })])
};
const HoldIcon = {
  render: () => h('svg', { fill: 'none', stroke: 'currentColor', viewBox: '0 0 24 24' },
    [h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-width': '2', d: 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z' })])
};

const statusIconComponent = computed(() => ({
  PASSED:  PassIcon,
  FAILED:  FailIcon,
  PENDING: ClockIcon,
  ON_HOLD: HoldIcon,
}[result?.result?.status] ?? HoldIcon));

const bannerClass = computed(() => ({
  PASSED:  'banner--passed',
  FAILED:  'banner--failed',
  PENDING: 'banner--pending',
  ON_HOLD: 'banner--onhold',
}[result?.result?.status] ?? 'banner--onhold'));

const bgOrbClass = computed(() => ({
  PASSED:  'orb--passed',
  FAILED:  'orb--failed',
  PENDING: 'orb--pending',
  ON_HOLD: 'orb--onhold',
}[result?.result?.status] ?? 'orb--onhold'));

const statusMessage = computed(() => ({
  PASSED:  'Congratulations! You have qualified for admission.',
  FAILED:  'Your score did not meet the minimum cutoff for this examination.',
  PENDING: 'Your result has not been released yet. Please check back later.',
  ON_HOLD: 'Your result is currently under review by the Office of Admissions.',
}[result?.result?.status] ?? ''));

const additionalInstructions = computed(() => ({
  PASSED:  'Proceed to the official PUP online enrollment portal (enroll.pup.edu.ph) during the enrollment period. Prepare your original Senior High School documents and PSA birth certificate.',
  FAILED:  null,
  PENDING: 'Results are released in batches. Please check this portal again after the official results release date announced by the Office of Admissions.',
  ON_HOLD: 'Please visit the Office of Admissions in person at PUP Sta. Mesa, Manila and present a valid ID and your examination slip.',
}[result?.result?.status] ?? null));

const instructionHeading = computed(() => ({
  PASSED:  'Next Steps',
  PENDING: 'What to Do',
  ON_HOLD: 'Action Required',
}[result?.result?.status] ?? 'Note'));

const instructionClass = computed(() => ({
  PASSED:  'instr--passed',
  PENDING: 'instr--pending',
  ON_HOLD: 'instr--onhold',
}[result?.result?.status] ?? 'instr--pending'));
</script>

<style scoped>
.results-page {
  min-height: calc(100vh - 3.75rem);
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 3rem 1.5rem;
  position: relative;
  overflow: hidden;
  background: var(--bg-base);
}

.results-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
  overflow: hidden;
}

.results-orb {
  position: absolute;
  width: 600px;
  height: 600px;
  border-radius: 50%;
  filter: blur(120px);
  opacity: 0.12;
  top: -100px;
  right: -100px;
}

.orb--passed  { background: radial-gradient(circle, #16a34a 0%, transparent 70%); }
.orb--failed  { background: radial-gradient(circle, #dc2626 0%, transparent 70%); }
.orb--pending { background: radial-gradient(circle, #d97706 0%, transparent 70%); }
.orb--onhold  { background: radial-gradient(circle, #6e6e73 0%, transparent 70%); }

.results-inner {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 36rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* No result state */
.no-result {
  text-align: center;
  padding: 4rem 2rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
}

.no-result-icon {
  width: 5rem;
  height: 5rem;
  border-radius: var(--radius-2xl);
  background: var(--bg-elevated);
  color: var(--text-tertiary);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.5rem;
}

.no-result-title {
  font-family: var(--font-display);
  font-size: var(--text-xl);
  font-weight: 700;
  color: var(--text-primary);
}

.no-result-desc {
  font-size: var(--text-sm);
  color: var(--text-secondary);
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 0.5rem;
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--color-maroon);
  text-decoration: none;
  transition: gap var(--transition-fast);
}

.back-link:hover { gap: 0.6rem; }

/* Result card */
.result-card {
  overflow: hidden;
  padding: 0;
}

/* Banner */
.result-banner {
  padding: 2rem 1.5rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
}

.banner--passed  { background: linear-gradient(135deg, rgba(22,163,74,0.10) 0%, rgba(22,163,74,0.05) 100%); border-bottom: 1px solid rgba(22,163,74,0.15); }
.banner--failed  { background: linear-gradient(135deg, rgba(220,38,38,0.08) 0%, rgba(220,38,38,0.04) 100%); border-bottom: 1px solid rgba(220,38,38,0.12); }
.banner--pending { background: linear-gradient(135deg, rgba(217,119,6,0.08) 0%, rgba(217,119,6,0.04) 100%); border-bottom: 1px solid rgba(217,119,6,0.12); }
.banner--onhold  { background: linear-gradient(135deg, rgba(99,99,110,0.08) 0%, rgba(99,99,110,0.04) 100%); border-bottom: 1px solid var(--border); }

.banner-icon {
  width: 4rem;
  height: 4rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.25rem;
}

.banner--passed  .banner-icon { background: rgba(22,163,74,0.12);  color: #16a34a; }
.banner--failed  .banner-icon { background: rgba(220,38,38,0.12);  color: #dc2626; }
.banner--pending .banner-icon { background: rgba(217,119,6,0.12);  color: #d97706; }
.banner--onhold  .banner-icon { background: rgba(99,99,110,0.12);  color: var(--text-secondary); }

:global(.dark) .banner--passed  .banner-icon { color: #4ade80; }
:global(.dark) .banner--failed  .banner-icon { color: #f87171; }
:global(.dark) .banner--pending .banner-icon { color: #fbbf24; }

.banner-status {
  font-family: var(--font-display);
  font-size: 1.5rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.02em;
}

.banner--passed  .banner-status { color: #15803d; }
.banner--failed  .banner-status { color: #dc2626; }
.banner--pending .banner-status { color: #d97706; }

:global(.dark) .banner--passed  .banner-status { color: #4ade80; }
:global(.dark) .banner--failed  .banner-status { color: #f87171; }
:global(.dark) .banner--pending .banner-status { color: #fbbf24; }

.banner-message {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  max-width: 24rem;
  line-height: 1.5;
}

/* Result sections */
.result-section {
  border-top: 1px solid var(--border);
}

.result-section--program {
  background: rgba(128, 0, 0, 0.03);
}

:global(.dark) .result-section--program {
  background: rgba(128, 0, 0, 0.08);
}

.program-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem 0.25rem;
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--color-maroon);
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

:global(.dark) .program-header { color: #f87171; }

/* Instructions panel */
.instructions-panel {
  padding: 1rem 1.25rem;
  border-radius: var(--radius-lg);
  font-size: var(--text-sm);
  line-height: 1.65;
  border: 1px solid transparent;
}

.instructions-header {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.4rem;
  font-weight: 700;
}

.instr--passed  { background: rgba(22,163,74,0.08);   color: #15803d; border-color: rgba(22,163,74,0.18); }
.instr--pending { background: rgba(37,99,235,0.08);   color: #2563eb; border-color: rgba(37,99,235,0.15); }
.instr--onhold  { background: rgba(217,119,6,0.08);   color: #d97706; border-color: rgba(217,119,6,0.15); }

:global(.dark) .instr--passed  { background: rgba(74,222,128,0.10); color: #4ade80; border-color: rgba(74,222,128,0.20); }
:global(.dark) .instr--pending { background: rgba(96,165,250,0.10); color: #60a5fa; border-color: rgba(96,165,250,0.20); }
:global(.dark) .instr--onhold  { background: rgba(251,191,36,0.10); color: #fbbf24; border-color: rgba(251,191,36,0.20); }

/* Privacy */
.privacy-notice {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  font-size: var(--text-xs);
  color: var(--text-tertiary);
  padding: 0;
}

/* Actions */
.result-actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

@media (min-width: 480px) {
  .result-actions { flex-direction: row; }
}

.action-btn {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.75rem 1.25rem;
  border-radius: var(--radius-xl);
  font-size: var(--text-sm);
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  border: none;
  font-family: var(--font-body);
  transition: background var(--transition-fast), box-shadow var(--transition-fast), transform var(--transition-fast);
}

.action-btn:active { transform: scale(0.97); }

.action-btn--primary {
  background: var(--color-maroon);
  color: #FFFFFF;
  box-shadow: 0 1px 4px rgba(128,0,0,0.25);
}

.action-btn--primary:hover {
  background: var(--color-maroon-light);
  box-shadow: 0 3px 12px rgba(128,0,0,0.30);
  transform: translateY(-1px);
}

.action-btn--secondary {
  background: transparent;
  color: var(--text-secondary);
  border: 1px solid var(--border-medium);
}

.action-btn--secondary:hover {
  background: var(--bg-elevated);
  color: var(--text-primary);
}
</style>
