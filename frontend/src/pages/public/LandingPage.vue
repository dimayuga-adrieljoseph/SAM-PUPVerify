<template>
  <div class="landing">

    <!-- ══ HERO ══════════════════════════════════════════════════════════════ -->
    <section class="hero" aria-label="Hero section">
      <!-- Background mesh -->
      <div class="hero-bg" aria-hidden="true">
        <div class="hero-orb hero-orb-1"></div>
        <div class="hero-orb hero-orb-2"></div>
        <div class="hero-mesh"></div>
      </div>

      <div class="hero-inner">
        <!-- Live status badge -->
        <div class="hero-badge glass-badge" role="status">
          <span class="badge-dot animate-pulse-dot" aria-hidden="true"></span>
          Results for PUPCET 2025 are now available
        </div>

        <!-- Headline -->
        <h1 class="hero-title">Your Gateway<br><span class="hero-title-accent">to What's Next.</span></h1>

        <!-- Supporting text -->
        <p class="hero-desc">
          Access your entrance examination results through a secure,<br class="hidden md:block">
          simple, and reliable admission portal.
        </p>

        <!-- CTAs -->
        <div class="hero-actions">
          <RouterLink to="/check" class="hero-cta-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            Check My Results
          </RouterLink>
          <a href="#how-it-works" class="hero-cta-secondary">
            Learn More
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
          </a>
        </div>

        <p class="hero-hint">You will need your examination number and date of birth.</p>

        <!-- Stats row -->
        <div class="hero-stats" role="list" aria-label="Portal statistics">
          <div class="hero-stat" role="listitem">
            <span class="hero-stat-value">2025</span>
            <span class="hero-stat-label">School Year</span>
          </div>
          <div class="hero-stat-divider" aria-hidden="true"></div>
          <div class="hero-stat" role="listitem">
            <span class="hero-stat-value">Secure</span>
            <span class="hero-stat-label">Verification</span>
          </div>
          <div class="hero-stat-divider" aria-hidden="true"></div>
          <div class="hero-stat" role="listitem">
            <span class="hero-stat-value">Instant</span>
            <span class="hero-stat-label">Results Access</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ HOW IT WORKS ══════════════════════════════════════════════════════ -->
    <section id="how-it-works" class="section section-light" aria-labelledby="how-it-works-title">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-eyebrow">Process</span>
          <h2 id="how-it-works-title" class="section-title">How to Check Your Results</h2>
          <p class="section-desc">Three simple steps to access your entrance examination results.</p>
        </div>

        <div class="steps-grid" role="list">
          <div
            v-for="step in howItWorks"
            :key="step.step"
            class="step-card glass-card"
            role="listitem"
          >
            <div class="step-number" aria-hidden="true">{{ step.step }}</div>
            <div class="step-icon-wrap" aria-hidden="true">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="step.iconPath"/>
              </svg>
            </div>
            <h3 class="step-title">{{ step.title }}</h3>
            <p class="step-desc">{{ step.description }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ ANNOUNCEMENTS ════════════════════════════════════════════════════ -->
    <section class="section section-tinted" aria-labelledby="announcements-title">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-eyebrow">News</span>
          <h2 id="announcements-title" class="section-title">Announcements</h2>
        </div>

        <!-- Loading skeleton -->
        <div v-if="announcementsLoading" class="announcements-grid" aria-label="Loading announcements" aria-busy="true">
          <div v-for="i in 4" :key="i" class="skeleton-card">
            <div class="skeleton" style="height: 0.75rem; width: 30%; margin-bottom: 0.6rem;"></div>
            <div class="skeleton" style="height: 1rem; width: 80%; margin-bottom: 0.4rem;"></div>
            <div class="skeleton" style="height: 0.75rem; width: 95%;"></div>
          </div>
        </div>

        <div v-else-if="announcements.length" class="announcements-grid">
          <article
            v-for="a in announcements"
            :key="a.id"
            class="announcement-card glass-card"
          >
            <div class="announce-meta">
              <span class="announce-category" :class="`cat-${a.category}`">{{ a.category }}</span>
              <time class="announce-date" :datetime="a.published_at">{{ formatDate(a.published_at) }}</time>
              <span v-if="a.is_pinned" class="announce-pin" title="Pinned announcement" aria-label="Pinned">
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
              </span>
            </div>
            <h3 class="announce-title">{{ a.title }}</h3>
            <p class="announce-excerpt">{{ a.content }}</p>
          </article>
        </div>

        <div v-else class="empty-announcements">
          <p>No announcements at this time. Check back later.</p>
        </div>
      </div>
    </section>

    <!-- ══ IMPORTANT DATES ══════════════════════════════════════════════════ -->
    <section class="section section-light" aria-labelledby="important-dates-title">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-eyebrow">Calendar</span>
          <h2 id="important-dates-title" class="section-title">Important Dates</h2>
        </div>

        <div class="dates-grid" role="list">
          <div
            v-for="item in importantDates"
            :key="item.label"
            class="date-item"
            :class="item.status === 'past' ? 'date-item--past' : 'date-item--upcoming'"
            role="listitem"
          >
            <div class="date-dot" :class="item.status === 'past' ? 'dot-past' : 'dot-upcoming'" aria-hidden="true"></div>
            <div>
              <div class="date-label">{{ item.label }}</div>
              <div class="date-value" :class="item.status === 'past' ? 'text-secondary-muted' : 'text-maroon'">
                {{ item.date }}
              </div>
            </div>
            <span v-if="item.status !== 'past'" class="date-badge" aria-label="Upcoming">Upcoming</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ INSTRUCTIONS ═════════════════════════════════════════════════════ -->
    <section class="section section-tinted" aria-labelledby="instructions-title">
      <div class="section-inner section-narrow">
        <div class="section-header">
          <span class="section-eyebrow">Enrollment</span>
          <h2 id="instructions-title" class="section-title">Instructions for Qualified Applicants</h2>
          <p class="section-desc">Follow these steps after receiving a passing result.</p>
        </div>

        <ol class="instructions-list" role="list">
          <li
            v-for="(instruction, i) in instructions"
            :key="i"
            class="instruction-item glass-card"
          >
            <div class="instruction-num" aria-hidden="true">{{ i + 1 }}</div>
            <p class="instruction-text">{{ instruction }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- ══ FAQ ══════════════════════════════════════════════════════════════ -->
    <section class="section section-light" aria-labelledby="faq-title">
      <div class="section-inner section-narrow">
        <div class="section-header">
          <span class="section-eyebrow">Support</span>
          <h2 id="faq-title" class="section-title">Frequently Asked Questions</h2>
        </div>

        <div class="faq-list" role="list">
          <div
            v-for="(faq, i) in faqs"
            :key="i"
            class="faq-item"
            role="listitem"
          >
            <button
              class="faq-question"
              @click="toggleFaq(i)"
              :aria-expanded="openFaq === i"
              :aria-controls="`faq-answer-${i}`"
            >
              <span>{{ faq.question }}</span>
              <svg
                class="faq-chevron"
                :class="{ 'is-open': openFaq === i }"
                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
              </svg>
            </button>
            <Transition name="faq-answer">
              <div
                v-if="openFaq === i"
                :id="`faq-answer-${i}`"
                class="faq-answer"
                role="region"
              >
                <p>{{ faq.answer }}</p>
              </div>
            </Transition>
          </div>
        </div>
      </div>
    </section>

    <!-- ══ CTA BANNER ════════════════════════════════════════════════════════ -->
    <section class="cta-banner" aria-label="Call to action">
      <div class="cta-bg" aria-hidden="true">
        <div class="cta-orb cta-orb-1"></div>
        <div class="cta-orb cta-orb-2"></div>
      </div>
      <div class="cta-inner">
        <h2 class="cta-title">Ready to check your results?</h2>
        <p class="cta-desc">Have your examination number and date of birth ready.</p>
        <RouterLink to="/check" class="cta-btn">
          Check Results Now
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
          </svg>
        </RouterLink>
      </div>
    </section>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { formatDate } from '@/utils/helpers';
import { mockFAQs, mockImportantDates } from '@/services/mock/mockData';
import announcementService from '@/services/announcementService';

const announcements        = ref([]);
const announcementsLoading = ref(true);
const openFaq              = ref(null);

const faqs          = mockFAQs;
const importantDates = mockImportantDates;

const howItWorks = [
  {
    step: 1,
    title: 'Enter Your Details',
    description: 'Provide your examination number exactly as printed on your admission slip and your date of birth.',
    iconPath: 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
  },
  {
    step: 2,
    title: 'Submit and Verify',
    description: 'The system will securely verify your credentials against the official examination records.',
    iconPath: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    step: 3,
    title: 'View Your Result',
    description: 'Your result, admission status, and qualified program will be displayed immediately.',
    iconPath: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
  },
];

const instructions = [
  'Check your result using your Examination Number and Date of Birth on this portal.',
  'If you passed, download or note your Result Slip which contains your qualified program.',
  'Visit the official PUP online enrollment portal (enroll.pup.edu.ph) during the designated enrollment period.',
  'Upload the required documents: original Grade 12 report card, PSA birth certificate, and 2×2 ID photos.',
  'Complete enrollment within the specified period. Late enrollment will not be entertained.',
  'Report to your college on the first day of classes with all original documents.',
];

function toggleFaq(i) {
  openFaq.value = openFaq.value === i ? null : i;
}

onMounted(async () => {
  try {
    announcements.value = await announcementService.getPublished();
  } finally {
    announcementsLoading.value = false;
  }
});
</script>

<style scoped>
/* ── Shared section structure ───────────────────────────────────────────── */
.section {
  padding: 5rem 0;
}

.section-light {
  background: var(--bg-base);
}

.section-tinted {
  background: var(--bg-elevated);
}

:global(.dark) .section-light {
  background: var(--bg-base);
}

:global(.dark) .section-tinted {
  background: var(--bg-elevated);
}

.section-inner {
  max-width: 72rem;
  margin: 0 auto;
  padding: 0 1.5rem;
}

.section-narrow {
  max-width: 52rem;
}

.section-header {
  text-align: center;
  margin-bottom: 3rem;
}

.section-eyebrow {
  display: inline-block;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--color-maroon);
  background: rgba(128, 0, 0, 0.08);
  border: 1px solid rgba(128, 0, 0, 0.15);
  border-radius: var(--radius-full);
  padding: 0.25rem 0.75rem;
  margin-bottom: 0.75rem;
}

.section-title {
  font-family: var(--font-display);
  font-size: clamp(1.5rem, 3vw, 2.25rem);
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
  line-height: 1.15;
  margin: 0.5rem 0;
}

.section-desc {
  font-size: var(--text-base);
  color: var(--text-secondary);
  max-width: 36rem;
  margin: 0 auto;
  line-height: 1.6;
}

/* ── Hero ─────────────────────────────────────────────────────────────────── */
.hero {
  position: relative;
  overflow: hidden;
  background: linear-gradient(165deg, #800000 0%, #5A0000 55%, #2D0000 100%);
  padding: 6rem 0 5rem;
  isolation: isolate;
}

.hero-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.hero-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.35;
}

.hero-orb-1 {
  width: 50vw;
  height: 50vw;
  max-width: 600px;
  max-height: 600px;
  background: radial-gradient(circle, rgba(255, 215, 0, 0.5) 0%, transparent 70%);
  top: -20%;
  right: -10%;
  animation: float 8s ease-in-out infinite;
}

.hero-orb-2 {
  width: 40vw;
  height: 40vw;
  max-width: 450px;
  max-height: 450px;
  background: radial-gradient(circle, rgba(180, 0, 0, 0.6) 0%, transparent 70%);
  bottom: -20%;
  left: -5%;
  animation: float 10s ease-in-out infinite reverse;
}

.hero-mesh {
  position: absolute;
  inset: 0;
  background-image:
    radial-gradient(rgba(255,255,255,0.03) 1px, transparent 1px);
  background-size: 32px 32px;
}

.hero-inner {
  position: relative;
  z-index: 1;
  max-width: 56rem;
  margin: 0 auto;
  padding: 0 1.5rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.4rem 1rem;
  font-size: var(--text-xs);
  font-weight: 600;
  color: rgba(255, 255, 255, 0.85);
  letter-spacing: 0.02em;
  margin-bottom: 1.75rem;
}

.badge-dot {
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 50%;
  background: #4ade80;
  flex-shrink: 0;
}

.hero-title {
  font-family: var(--font-display);
  font-size: clamp(2.5rem, 7vw, 4.5rem);
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.04em;
  line-height: 1.05;
  margin-bottom: 1.25rem;
}

.hero-title-accent {
  background: linear-gradient(135deg, #FFD700 0%, #FFB700 60%, #FFD700 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.hero-desc {
  font-size: clamp(1rem, 2vw, 1.2rem);
  color: rgba(255, 255, 255, 0.70);
  line-height: 1.65;
  max-width: 36rem;
  margin-bottom: 2.25rem;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  justify-content: center;
  margin-bottom: 0.75rem;
}

.hero-cta-primary {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: var(--color-gold);
  color: var(--color-maroon-dark);
  font-weight: 700;
  font-size: var(--text-base);
  padding: 0.85rem 1.75rem;
  border-radius: var(--radius-xl);
  text-decoration: none;
  box-shadow: 0 4px 20px rgba(255, 215, 0, 0.35), 0 2px 6px rgba(0, 0, 0, 0.20);
  transition: transform var(--transition-fast), box-shadow var(--transition-fast), background var(--transition-fast);
}

.hero-cta-primary:hover {
  background: var(--color-gold-light);
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(255, 215, 0, 0.45), 0 4px 10px rgba(0, 0, 0, 0.25);
}

.hero-cta-primary:active {
  transform: scale(0.97);
}

.hero-cta-secondary {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: rgba(255, 255, 255, 0.10);
  color: rgba(255, 255, 255, 0.80);
  font-weight: 500;
  font-size: var(--text-sm);
  padding: 0.75rem 1.25rem;
  border-radius: var(--radius-xl);
  text-decoration: none;
  border: 1px solid rgba(255, 255, 255, 0.18);
  backdrop-filter: blur(8px);
  transition: background var(--transition-fast), color var(--transition-fast);
}

.hero-cta-secondary:hover {
  background: rgba(255, 255, 255, 0.16);
  color: #FFFFFF;
}

.hero-hint {
  font-size: var(--text-xs);
  color: rgba(255, 255, 255, 0.35);
  margin-bottom: 2.5rem;
}

/* Stats */
.hero-stats {
  display: flex;
  align-items: center;
  gap: 0;
  background: rgba(255, 255, 255, 0.07);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: var(--radius-2xl);
  padding: 1rem 2rem;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0;
}

.hero-stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0 1.75rem;
}

.hero-stat-value {
  font-family: var(--font-display);
  font-size: 1.375rem;
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.02em;
}

.hero-stat-label {
  font-size: 0.65rem;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.45);
  letter-spacing: 0.03em;
  text-transform: uppercase;
  margin-top: 0.1rem;
}

.hero-stat-divider {
  width: 1px;
  height: 2.5rem;
  background: rgba(255, 255, 255, 0.12);
  flex-shrink: 0;
}

/* ── Steps ────────────────────────────────────────────────────────────────── */
.steps-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.25rem;
}

@media (min-width: 768px) {
  .steps-grid { grid-template-columns: repeat(3, 1fr); }
}

.step-card {
  padding: 2rem 1.5rem;
  position: relative;
}

.step-number {
  position: absolute;
  top: 1.25rem;
  right: 1.25rem;
  font-family: var(--font-display);
  font-size: 3.5rem;
  font-weight: 800;
  color: rgba(128, 0, 0, 0.06);
  line-height: 1;
  pointer-events: none;
  user-select: none;
}

:global(.dark) .step-number {
  color: rgba(255, 215, 0, 0.06);
}

.step-icon-wrap {
  width: 3rem;
  height: 3rem;
  border-radius: var(--radius-lg);
  background: rgba(128, 0, 0, 0.08);
  color: var(--color-maroon);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

:global(.dark) .step-icon-wrap {
  background: rgba(128, 0, 0, 0.20);
  color: #f87171;
}

.step-title {
  font-family: var(--font-display);
  font-size: var(--text-lg);
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 0.5rem;
  letter-spacing: -0.015em;
}

.step-desc {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  line-height: 1.6;
}

/* ── Announcements ────────────────────────────────────────────────────────── */
.announcements-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 640px) {
  .announcements-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (min-width: 1024px) {
  .announcements-grid { grid-template-columns: repeat(4, 1fr); }
}

.announcement-card {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.announce-meta {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.announce-category {
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 0.15rem 0.5rem;
  border-radius: var(--radius-full);
  border: 1px solid transparent;
}

.cat-results   { background: rgba(22,163,74,0.10);  color: #15803d; border-color: rgba(22,163,74,0.20); }
.cat-schedule  { background: rgba(37,99,235,0.10);  color: #2563eb; border-color: rgba(37,99,235,0.20); }
.cat-important { background: rgba(128,0,0,0.10);    color: #800000; border-color: rgba(128,0,0,0.20); }
.cat-general   { background: rgba(99,99,110,0.10);  color: var(--text-secondary); border-color: var(--border-medium); }

:global(.dark) .cat-results   { background: rgba(74,222,128,0.12); color: #4ade80; }
:global(.dark) .cat-schedule  { background: rgba(96,165,250,0.12); color: #60a5fa; }
:global(.dark) .cat-important { background: rgba(248,113,113,0.12); color: #f87171; }

.announce-date {
  font-size: 0.65rem;
  color: var(--text-tertiary);
}

.announce-pin {
  color: var(--color-gold-dark);
  margin-left: auto;
}

.announce-title {
  font-size: var(--text-sm);
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.4;
}

.announce-excerpt {
  font-size: var(--text-xs);
  color: var(--text-secondary);
  line-height: 1.6;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.empty-announcements {
  text-align: center;
  padding: 3rem;
  color: var(--text-tertiary);
  font-size: var(--text-sm);
}

.skeleton-card {
  background: var(--surface-solid);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  padding: 1.25rem;
}

/* ── Important dates ──────────────────────────────────────────────────────── */
.dates-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.75rem;
}

@media (min-width: 640px) {
  .dates-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (min-width: 1024px) {
  .dates-grid { grid-template-columns: repeat(3, 1fr); }
}

.date-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 1rem 1.25rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.date-item--upcoming {
  background: rgba(128, 0, 0, 0.04);
  border-color: rgba(128, 0, 0, 0.12);
}

.date-item--upcoming:hover {
  border-color: rgba(128, 0, 0, 0.25);
  box-shadow: 0 2px 12px rgba(128, 0, 0, 0.08);
}

.date-item--past {
  background: var(--bg-elevated);
  opacity: 0.65;
}

.date-dot {
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 50%;
  flex-shrink: 0;
  margin-top: 0.3rem;
}

.dot-upcoming { background: var(--color-maroon); }
.dot-past     { background: var(--text-tertiary); }

.date-label {
  font-size: var(--text-sm);
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 0.15rem;
}

.date-value {
  font-size: var(--text-sm);
  font-weight: 500;
}

.text-secondary-muted { color: var(--text-tertiary); }
.text-maroon { color: var(--color-maroon); }

:global(.dark) .text-maroon { color: #f87171; }

.date-badge {
  margin-left: auto;
  flex-shrink: 0;
  font-size: 0.6rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--color-maroon);
  background: rgba(128, 0, 0, 0.08);
  border: 1px solid rgba(128, 0, 0, 0.15);
  border-radius: var(--radius-full);
  padding: 0.15rem 0.4rem;
}

/* ── Instructions ─────────────────────────────────────────────────────────── */
.instructions-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.instruction-item {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  padding: 1.125rem 1.25rem;
}

.instruction-num {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 1.75rem;
  height: 1.75rem;
  border-radius: 50%;
  background: var(--color-maroon);
  color: #FFFFFF;
  font-size: var(--text-xs);
  font-weight: 800;
  flex-shrink: 0;
}

.instruction-text {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  line-height: 1.65;
  padding-top: 0.1rem;
}

/* ── FAQ ──────────────────────────────────────────────────────────────────── */
.faq-list {
  display: flex;
  flex-direction: column;
  gap: 0;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  overflow: hidden;
  background: var(--surface-solid);
  box-shadow: var(--shadow-sm);
}

:global(.dark) .faq-list {
  background: var(--bg-elevated);
}

.faq-item {
  border-bottom: 1px solid var(--border);
}

.faq-item:last-child {
  border-bottom: none;
}

.faq-question {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.125rem 1.25rem;
  background: transparent;
  border: none;
  cursor: pointer;
  text-align: left;
  color: var(--text-primary);
  font-size: var(--text-sm);
  font-weight: 600;
  font-family: var(--font-body);
  transition: background var(--transition-fast);
}

.faq-question:hover {
  background: var(--bg-sunken);
}

.faq-chevron {
  width: 1rem;
  height: 1rem;
  color: var(--text-tertiary);
  flex-shrink: 0;
  transition: transform 220ms ease;
}

.faq-chevron.is-open {
  transform: rotate(180deg);
  color: var(--color-maroon);
}

.faq-answer {
  padding: 0 1.25rem 1.125rem;
  font-size: var(--text-sm);
  color: var(--text-secondary);
  line-height: 1.65;
  border-top: 1px solid var(--border);
  padding-top: 1rem;
}

.faq-answer-enter-active {
  transition: opacity 200ms ease, transform 200ms ease;
}
.faq-answer-leave-active {
  transition: opacity 150ms ease;
}
.faq-answer-enter-from {
  opacity: 0;
  transform: translateY(-6px);
}
.faq-answer-leave-to {
  opacity: 0;
}

/* ── CTA Banner ───────────────────────────────────────────────────────────── */
.cta-banner {
  position: relative;
  overflow: hidden;
  background: linear-gradient(135deg, #800000 0%, #600000 100%);
  padding: 5rem 0;
  text-align: center;
  isolation: isolate;
}

.cta-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.cta-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(60px);
}

.cta-orb-1 {
  width: 400px;
  height: 400px;
  background: rgba(255, 215, 0, 0.12);
  top: -100px;
  right: 10%;
  animation: float 7s ease-in-out infinite;
}

.cta-orb-2 {
  width: 300px;
  height: 300px;
  background: rgba(180, 0, 0, 0.30);
  bottom: -80px;
  left: 5%;
  animation: float 9s ease-in-out infinite reverse;
}

.cta-inner {
  position: relative;
  z-index: 1;
  max-width: 36rem;
  margin: 0 auto;
  padding: 0 1.5rem;
}

.cta-title {
  font-family: var(--font-display);
  font-size: clamp(1.5rem, 4vw, 2.25rem);
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.025em;
  margin-bottom: 0.75rem;
}

.cta-desc {
  font-size: var(--text-base);
  color: rgba(255, 255, 255, 0.60);
  margin-bottom: 2rem;
}

.cta-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: var(--color-gold);
  color: var(--color-maroon-dark);
  font-weight: 700;
  font-size: var(--text-base);
  padding: 0.85rem 2rem;
  border-radius: var(--radius-xl);
  text-decoration: none;
  box-shadow: 0 4px 20px rgba(255, 215, 0, 0.35);
  transition: transform var(--transition-fast), box-shadow var(--transition-fast), background var(--transition-fast);
}

.cta-btn:hover {
  background: var(--color-gold-light);
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(255, 215, 0, 0.45);
}

.cta-btn:active {
  transform: scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .hero-orb-1, .hero-orb-2, .cta-orb-1, .cta-orb-2 {
    animation: none;
  }
}
</style>
