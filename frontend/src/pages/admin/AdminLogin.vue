<template>
  <div class="login-page">
    <!-- Background decoration -->
    <div class="login-bg" aria-hidden="true">
      <div class="login-orb login-orb-1"></div>
      <div class="login-orb login-orb-2"></div>
      <div class="login-mesh"></div>
    </div>

    <div class="login-layout">
      <!-- Left panel (decorative — hidden on small screens) -->
      <div class="login-panel" aria-hidden="true">
        <div class="login-panel-content">
          <div class="panel-logo">
            <svg width="48" height="48" viewBox="0 0 36 36" fill="none">
              <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
                fill="rgba(255,215,0,0.90)"/>
              <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans','Inter',sans-serif"
                font-size="11" font-weight="800" fill="#800000" letter-spacing="-0.5">PV</text>
            </svg>
          </div>
          <h2 class="panel-title">PUPVerify</h2>
          <p class="panel-subtitle">Administration Portal</p>
          <p class="panel-desc">Manage applicants, examination records, and admission results for the Polytechnic University of the Philippines.</p>
          <div class="panel-features">
            <div v-for="feat in features" :key="feat" class="panel-feature">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
              </svg>
              {{ feat }}
            </div>
          </div>
        </div>
      </div>

      <!-- Right: form -->
      <div class="login-form-wrap">
        <!-- Mobile brand -->
        <div class="login-mobile-brand lg:hidden">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z" fill="#800000"/>
            <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans','Inter',sans-serif" font-size="11" font-weight="800" fill="#FFD700" letter-spacing="-0.5">PV</text>
          </svg>
          <span class="mobile-brand-name">PUPVerify</span>
        </div>

        <div class="login-card glass-form">
          <h1 class="login-title">Sign In</h1>
          <p class="login-subtitle">Access the administration portal.</p>

          <form @submit.prevent="handleLogin" novalidate aria-label="Login form">
            <!-- Email -->
            <div class="field-group">
              <label for="email" class="field-label">Email Address</label>
              <input
                id="email"
                v-model.trim="form.email"
                type="email"
                autocomplete="email"
                placeholder="admin@pup.edu.ph"
                :class="['field-input', { 'is-error': errors.email }]"
                :aria-invalid="!!errors.email"
                :aria-describedby="errors.email ? 'email-error' : undefined"
              />
              <p v-if="errors.email" id="email-error" class="field-error" role="alert">{{ errors.email }}</p>
            </div>

            <!-- Password -->
            <div class="field-group" style="margin-bottom: 1.5rem;">
              <label for="password" class="field-label">Password</label>
              <div style="position:relative;">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="••••••••"
                  :class="['field-input', 'field-input--pr', { 'is-error': errors.password }]"
                  :aria-invalid="!!errors.password"
                  :aria-describedby="errors.password ? 'pass-error' : undefined"
                />
                <button
                  type="button"
                  class="eye-btn"
                  @click="showPassword = !showPassword"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                >
                  <svg v-if="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                  </svg>
                  <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                  </svg>
                </button>
              </div>
              <p v-if="errors.password" id="pass-error" class="field-error" role="alert">{{ errors.password }}</p>
            </div>

            <!-- Auth error -->
            <AlertMessage v-if="authStore.error" :message="authStore.error" type="error" class="mb-4" />

            <!-- Submit -->
            <button
              type="submit"
              :disabled="authStore.loading"
              class="login-submit"
              :aria-busy="authStore.loading"
            >
              <LoadingSpinner v-if="authStore.loading" size="sm" />
              <span>{{ authStore.loading ? 'Signing in…' : 'Sign In' }}</span>
            </button>
          </form>
        </div>

        <!-- Demo credentials -->
        <div class="demo-credentials">
          <div class="demo-header">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
            Demo credentials — password: <code>password</code>
          </div>
          <div class="demo-roles">
            <button @click="fillCredential('superadmin@pup.edu.ph')" class="demo-role">Super Admin</button>
            <button @click="fillCredential('admissions@pup.edu.ph')" class="demo-role">Admin</button>
            <button @click="fillCredential('records@pup.edu.ph')" class="demo-role">Staff</button>
          </div>
        </div>

        <div class="back-to-portal">
          <RouterLink to="/" class="back-link">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Public Portal
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/authStore';
import AlertMessage  from '@/components/AlertMessage.vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';

const router    = useRouter();
const authStore = useAuthStore();
const showPassword = ref(false);

const form   = ref({ email: '', password: '' });
const errors = ref({ email: '', password: '' });

const features = [
  'Manage applicant records',
  'Upload and manage exam results',
  'Publish announcements',
  'View system audit logs',
];

function fillCredential(email) {
  form.value.email    = email;
  form.value.password = 'password';
}

function validate() {
  errors.value = { email: '', password: '' };
  let valid = true;
  if (!form.value.email) {
    errors.value.email = 'Email address is required.';
    valid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) {
    errors.value.email = 'Enter a valid email address.';
    valid = false;
  }
  if (!form.value.password) {
    errors.value.password = 'Password is required.';
    valid = false;
  }
  return valid;
}

async function handleLogin() {
  if (!validate()) return;
  try {
    await authStore.login(form.value);
    const redirect = new URLSearchParams(window.location.search).get('redirect');
    router.push(redirect ?? { name: 'admin-dashboard' });
  } catch { /* error shown via authStore.error */ }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg-base);
  position: relative;
  overflow: hidden;
}

/* Background */
.login-bg {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.login-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(100px);
}

.login-orb-1 {
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(128,0,0,0.12) 0%, transparent 70%);
  top: -150px;
  left: -100px;
}

.login-orb-2 {
  width: 400px;
  height: 400px;
  background: radial-gradient(circle, rgba(255,215,0,0.06) 0%, transparent 70%);
  bottom: -100px;
  right: -100px;
}

.login-mesh {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(128,0,0,0.04) 1px, transparent 1px);
  background-size: 28px 28px;
}

/* Layout */
.login-layout {
  position: relative;
  z-index: 1;
  display: flex;
  width: 100%;
  max-width: 56rem;
  min-height: 100vh;
  align-items: stretch;
  margin: 0 auto;
}

@media (min-width: 1024px) {
  .login-layout {
    min-height: auto;
    border-radius: var(--radius-3xl);
    overflow: hidden;
    box-shadow: var(--shadow-xl);
    min-height: 36rem;
    margin: 2rem;
    max-height: calc(100vh - 4rem);
    align-items: center;
  }
}

/* Left panel */
.login-panel {
  display: none;
  width: 42%;
  flex-shrink: 0;
  background: linear-gradient(165deg, #800000 0%, #5A0000 55%, #2D0000 100%);
  padding: 3rem 2.5rem;
  position: relative;
  overflow: hidden;
}

@media (min-width: 1024px) {
  .login-panel { display: flex; align-items: center; }
}

.login-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(255,255,255,0.03) 1px, transparent 1px);
  background-size: 24px 24px;
}

.login-panel-content {
  position: relative;
  z-index: 1;
}

.panel-logo {
  margin-bottom: 1.25rem;
}

.panel-title {
  font-family: var(--font-display);
  font-size: 2rem;
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.03em;
  margin-bottom: 0.25rem;
}

.panel-subtitle {
  font-size: var(--text-sm);
  font-weight: 500;
  color: rgba(255,215,0,0.80);
  letter-spacing: 0.03em;
  text-transform: uppercase;
  font-size: 0.7rem;
  margin-bottom: 1.5rem;
}

.panel-desc {
  font-size: var(--text-sm);
  color: rgba(255,255,255,0.55);
  line-height: 1.65;
  margin-bottom: 2rem;
}

.panel-features {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.panel-feature {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: var(--text-xs);
  color: rgba(255,255,255,0.65);
}

.panel-feature svg {
  color: rgba(255,215,0,0.80);
  flex-shrink: 0;
}

/* Form wrap */
.login-form-wrap {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2.5rem 1.5rem;
  gap: 1rem;
  background: var(--bg-base);
}

@media (min-width: 1024px) {
  .login-form-wrap {
    padding: 3rem;
    background: var(--bg-elevated);
  }
}

/* Mobile brand */
.login-mobile-brand {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.mobile-brand-name {
  font-family: var(--font-display);
  font-size: 1.25rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
}

/* Card */
.login-card {
  width: 100%;
  max-width: 24rem;
  padding: 2rem;
}

.login-title {
  font-family: var(--font-display);
  font-size: 1.5rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
  margin-bottom: 0.25rem;
}

.login-subtitle {
  font-size: var(--text-sm);
  color: var(--text-secondary);
  margin-bottom: 1.75rem;
}

/* Fields */
.field-group {
  margin-bottom: 1.125rem;
}

.field-label {
  display: block;
  font-size: var(--text-xs);
  font-weight: 700;
  color: var(--text-secondary);
  letter-spacing: 0.06em;
  text-transform: uppercase;
  margin-bottom: 0.4rem;
}

.field-input {
  width: 100%;
  padding: 0.65rem 0.875rem;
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
  background: var(--bg-base);
}

.field-input::placeholder { color: var(--text-tertiary); }

.field-input:focus {
  border-color: var(--color-maroon);
  box-shadow: 0 0 0 3px rgba(128,0,0,0.12);
}

.field-input.is-error {
  border-color: #dc2626;
  box-shadow: 0 0 0 3px rgba(220,38,38,0.10);
}

.field-input--pr {
  padding-right: 2.75rem;
}

.field-error {
  font-size: var(--text-xs);
  color: #dc2626;
  margin-top: 0.35rem;
}

.eye-btn {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-tertiary);
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: var(--radius-sm);
  transition: color var(--transition-fast);
}

.eye-btn:hover { color: var(--text-secondary); }

/* Submit */
.login-submit {
  width: 100%;
  padding: 0.8rem 1.5rem;
  border-radius: var(--radius-xl);
  background: var(--color-maroon);
  color: #FFFFFF;
  font-size: var(--text-sm);
  font-weight: 700;
  font-family: var(--font-body);
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  box-shadow: 0 2px 10px rgba(128,0,0,0.25);
  transition: background var(--transition-fast), box-shadow var(--transition-fast), transform var(--transition-fast);
}

.login-submit:hover:not(:disabled) {
  background: var(--color-maroon-light);
  box-shadow: 0 4px 18px rgba(128,0,0,0.35);
  transform: translateY(-1px);
}

.login-submit:active:not(:disabled) { transform: scale(0.98); }

.login-submit:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

/* Demo */
.demo-credentials {
  width: 100%;
  max-width: 24rem;
  background: rgba(217,119,6,0.06);
  border: 1px solid rgba(217,119,6,0.15);
  border-radius: var(--radius-lg);
  padding: 0.875rem 1rem;
  font-size: var(--text-xs);
  color: #d97706;
}

:global(.dark) .demo-credentials {
  background: rgba(245,158,11,0.08);
  border-color: rgba(251,191,36,0.15);
  color: #fbbf24;
}

.demo-header {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.6rem;
  font-weight: 600;
}

.demo-header code {
  font-family: 'SF Mono', 'Fira Code', monospace;
  background: rgba(0,0,0,0.08);
  padding: 0.1em 0.4em;
  border-radius: 3px;
}

:global(.dark) .demo-header code {
  background: rgba(255,255,255,0.10);
}

.demo-roles {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.demo-role {
  font-size: 0.65rem;
  font-weight: 600;
  padding: 0.2rem 0.6rem;
  border-radius: var(--radius-full);
  background: rgba(217,119,6,0.12);
  color: #d97706;
  border: 1px solid rgba(217,119,6,0.20);
  cursor: pointer;
  transition: background var(--transition-fast);
}

:global(.dark) .demo-role {
  background: rgba(245,158,11,0.15);
  color: #fbbf24;
  border-color: rgba(251,191,36,0.20);
}

.demo-role:hover {
  background: rgba(217,119,6,0.20);
}

/* Back link */
.back-to-portal {
  width: 100%;
  max-width: 24rem;
  text-align: center;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: var(--text-xs);
  font-weight: 500;
  color: var(--text-tertiary);
  text-decoration: none;
  transition: color var(--transition-fast);
}

.back-link:hover { color: var(--color-maroon); }
</style>
