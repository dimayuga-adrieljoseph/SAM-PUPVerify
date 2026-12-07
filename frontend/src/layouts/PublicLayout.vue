<template>
  <div class="public-layout">
    <!-- Floating Glass Navigation -->
    <header class="pub-nav" :class="{ 'pub-nav--scrolled': isScrolled }" role="banner">
      <div class="pub-nav-inner">
        <!-- Logo -->
        <RouterLink to="/" class="pub-nav-brand" aria-label="PUPVerify – Home">
          <div class="brand-icon" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 36 36" fill="none">
              <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
                fill="#800000" />
              <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z"
                fill="none" stroke="rgba(255,215,0,0.4)" stroke-width="1.5"/>
              <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans','Inter',sans-serif"
                font-size="11" font-weight="800" fill="#FFD700" letter-spacing="-0.5">PV</text>
            </svg>
          </div>
          <div class="brand-text">
            <span class="brand-name">PUPVerify</span>
            <span class="brand-sub hidden sm:block">PUP Results Portal</span>
          </div>
        </RouterLink>

        <!-- Desktop nav links -->
        <nav class="pub-nav-links" role="navigation" aria-label="Main navigation">
          <RouterLink
            to="/"
            class="nav-link"
            :class="{ 'is-active': $route.name === 'home' }"
          >Home</RouterLink>
          <RouterLink
            to="/check"
            class="nav-cta"
            :class="{ 'is-active': $route.name === 'check-results' || $route.name === 'results-display' }"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            Check Results
          </RouterLink>
        </nav>

        <!-- Right controls -->
        <div class="pub-nav-actions">
          <!-- Mobile menu -->
          <button
            class="mobile-menu-btn"
            @click="mobileMenuOpen = !mobileMenuOpen"
            :aria-expanded="mobileMenuOpen"
            aria-label="Toggle navigation menu"
          >
            <Transition name="icon-swap" mode="out-in">
              <svg v-if="!mobileMenuOpen" key="open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
              <svg v-else key="close" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </Transition>
          </button>
        </div>
      </div>

      <!-- Mobile menu -->
      <Transition name="mobile-menu">
        <div v-if="mobileMenuOpen" class="mobile-menu" role="navigation" aria-label="Mobile navigation">
          <RouterLink to="/" class="mobile-nav-link" @click="mobileMenuOpen = false">Home</RouterLink>
          <RouterLink to="/check" class="mobile-nav-link mobile-nav-cta" @click="mobileMenuOpen = false">
            Check My Results
          </RouterLink>
        </div>
      </Transition>
    </header>

    <!-- Page content -->
    <main class="pub-main" role="main">
      <Transition name="page" mode="out-in">
        <RouterView :key="$route.path" />
      </Transition>
    </main>

    <!-- Footer -->
    <footer class="pub-footer" role="contentinfo">
      <div class="footer-inner">
        <div class="footer-grid">
          <!-- Brand column -->
          <div class="footer-brand">
            <div class="footer-logo">
              <div class="footer-logo-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 36 36" fill="none">
                  <path d="M18 2L4 7.5V17c0 7.73 5.86 14.97 14 16.9C26.14 31.97 32 24.73 32 17V7.5L18 2z" fill="rgba(255,215,0,0.9)"/>
                  <text x="18" y="22" text-anchor="middle" font-family="'Plus Jakarta Sans','Inter',sans-serif" font-size="11" font-weight="800" fill="#800000" letter-spacing="-0.5">PV</text>
                </svg>
              </div>
              <span class="footer-brand-name">PUPVerify</span>
            </div>
            <p class="footer-tagline">Your Gateway to What's Next.</p>
            <p class="footer-inst">Polytechnic University of the Philippines<br>Office of Admissions</p>
          </div>

          <!-- Quick Links -->
          <div class="footer-col">
            <h3 class="footer-col-title">Quick Links</h3>
            <ul class="footer-links" role="list">
              <li><RouterLink to="/" class="footer-link">Home</RouterLink></li>
              <li><RouterLink to="/check" class="footer-link">Check Results</RouterLink></li>
              <li><a href="https://www.pup.edu.ph" target="_blank" rel="noopener noreferrer" class="footer-link">PUP Official Website ↗</a></li>
            </ul>
          </div>

          <!-- Contact -->
          <div class="footer-col">
            <h3 class="footer-col-title">Contact</h3>
            <ul class="footer-contact-list" role="list">
              <li>Office of Admissions</li>
              <li>Sta. Mesa, Manila 1016</li>
              <li><a href="mailto:admissions@pup.edu.ph" class="footer-link">admissions@pup.edu.ph</a></li>
              <li>(02) 335-0871 local 206</li>
            </ul>
          </div>
        </div>

        <div class="footer-bottom">
          <p>© {{ currentYear }} Polytechnic University of the Philippines. All rights reserved.</p>
          <p class="footer-admin-link">
            <RouterLink to="/admin/login" class="footer-link-muted">Admin Portal</RouterLink>
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';

const isScrolled    = ref(false);
const mobileMenuOpen = ref(false);
const currentYear   = computed(() => new Date().getFullYear());

function handleScroll() {
  isScrolled.value = window.scrollY > 20;
}

onMounted(() => window.addEventListener('scroll', handleScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', handleScroll));
</script>

<style scoped>
.public-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: var(--bg-base);
}

/* ── Navigation ───────────────────────────────────────────────────────────── */
.pub-nav {
  position: sticky;
  top: 0;
  z-index: 40;
  transition: background 300ms ease, box-shadow 300ms ease, border-color 300ms ease;
  background: rgba(245, 245, 247, 0.80);
  backdrop-filter: blur(32px) saturate(200%);
  -webkit-backdrop-filter: blur(32px) saturate(200%);
  border-bottom: 1px solid transparent;
}

.pub-nav--scrolled {
  background: rgba(245, 245, 247, 0.92);
  border-bottom-color: var(--border);
  box-shadow: 0 1px 20px rgba(0, 0, 0, 0.06);
}

.pub-nav-inner {
  max-width: 72rem;
  margin: 0 auto;
  padding: 0 1.5rem;
  height: 3.75rem;
  display: flex;
  align-items: center;
  gap: 1.5rem;
}

/* Brand */
.pub-nav-brand {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  text-decoration: none;
  flex-shrink: 0;
}

.brand-icon {
  display: flex;
  align-items: center;
}

.brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.brand-name {
  font-family: var(--font-display);
  font-size: 1rem;
  font-weight: 800;
  color: var(--text-primary);
  letter-spacing: -0.025em;
}

.brand-sub {
  font-size: 0.6rem;
  font-weight: 500;
  color: var(--text-tertiary);
  letter-spacing: 0.03em;
}

/* Nav links */
.pub-nav-links {
  display: none;
  align-items: center;
  gap: 0.25rem;
  margin-left: auto;
}

@media (min-width: 640px) {
  .pub-nav-links { display: flex; }
}

.nav-link {
  padding: 0.4rem 0.75rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  font-weight: 500;
  color: var(--text-secondary);
  text-decoration: none;
  transition: color var(--transition-fast), background var(--transition-fast);
}

.nav-link:hover,
.nav-link.is-active {
  color: var(--text-primary);
  background: var(--border);
}

.nav-cta {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.4rem 0.9rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  font-weight: 600;
  background: var(--color-maroon);
  color: #FFFFFF;
  text-decoration: none;
  box-shadow: 0 1px 4px rgba(128, 0, 0, 0.30);
  transition: background var(--transition-fast), box-shadow var(--transition-fast), transform var(--transition-fast);
}

.nav-cta:hover {
  background: var(--color-maroon-light);
  box-shadow: 0 3px 10px rgba(128, 0, 0, 0.35);
  transform: translateY(-1px);
}

.nav-cta:active {
  transform: scale(0.97);
}

/* Right controls */
.pub-nav-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-left: auto;
}

@media (min-width: 640px) {
  .pub-nav-actions {
    margin-left: 0;
  }
}

/* Mobile menu button */
.mobile-menu-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  height: 2rem;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border-medium);
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
  transition: background var(--transition-fast);
}

.mobile-menu-btn:hover {
  background: var(--bg-elevated);
}

@media (min-width: 640px) {
  .mobile-menu-btn { display: none; }
}

/* Mobile menu */
.mobile-menu {
  padding: 0.75rem 1.5rem 1rem;
  border-top: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.mobile-nav-link {
  display: block;
  padding: 0.65rem 0.75rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  font-weight: 500;
  color: var(--text-secondary);
  text-decoration: none;
  transition: background var(--transition-fast), color var(--transition-fast);
}

.mobile-nav-link:hover {
  background: var(--bg-sunken);
  color: var(--text-primary);
}

.mobile-nav-cta {
  background: var(--color-maroon);
  color: #FFFFFF;
  font-weight: 600;
  text-align: center;
  margin-top: 0.25rem;
}

.mobile-nav-cta:hover {
  background: var(--color-maroon-light);
  color: #FFFFFF;
}

/* Mobile menu transition */
.mobile-menu-enter-active,
.mobile-menu-leave-active {
  transition: opacity 180ms ease, transform 180ms ease;
}
.mobile-menu-enter-from {
  opacity: 0;
  transform: translateY(-6px);
}
.mobile-menu-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

/* Icon swap */
.icon-swap-enter-active, .icon-swap-leave-active { transition: opacity 100ms ease; }
.icon-swap-enter-from, .icon-swap-leave-to { opacity: 0; }

/* Page transition */
.page-enter-active, .page-leave-active {
  transition: opacity 200ms ease, transform 200ms ease;
}
.page-enter-from {
  opacity: 0;
  transform: translateY(8px);
}
.page-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* ── Main ─────────────────────────────────────────────────────────────────── */
.pub-main {
  flex: 1;
}

/* ── Footer ───────────────────────────────────────────────────────────────── */
.pub-footer {
  background: #1A0A0A;
  color: rgba(255, 255, 255, 0.70);
  margin-top: auto;
}

.footer-inner {
  max-width: 72rem;
  margin: 0 auto;
  padding: 3.5rem 1.5rem 2rem;
}

.footer-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 2.5rem;
  margin-bottom: 2.5rem;
}

@media (min-width: 768px) {
  .footer-grid {
    grid-template-columns: 1.4fr 1fr 1fr;
  }
}

.footer-brand {}

.footer-logo {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.footer-logo-icon {
  display: flex;
}

.footer-brand-name {
  font-family: var(--font-display);
  font-size: 1.125rem;
  font-weight: 800;
  color: #FFFFFF;
  letter-spacing: -0.025em;
}

.footer-tagline {
  font-size: var(--text-sm);
  color: rgba(255, 255, 255, 0.55);
  margin-bottom: 0.5rem;
  font-style: italic;
}

.footer-inst {
  font-size: var(--text-xs);
  color: rgba(255, 255, 255, 0.35);
  line-height: 1.6;
}

.footer-col-title {
  font-size: var(--text-xs);
  font-weight: 700;
  color: rgba(255, 215, 0, 0.75);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 0.75rem;
}

.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.footer-link {
  font-size: var(--text-sm);
  color: rgba(255, 255, 255, 0.50);
  text-decoration: none;
  transition: color var(--transition-fast);
}

.footer-link:hover {
  color: rgba(255, 255, 255, 0.90);
}

.footer-contact-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  font-size: var(--text-sm);
  color: rgba(255, 255, 255, 0.45);
  line-height: 1.6;
}

.footer-bottom {
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding-top: 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  font-size: var(--text-xs);
  color: rgba(255, 255, 255, 0.30);
}

.footer-link-muted {
  color: rgba(255, 255, 255, 0.25);
  text-decoration: none;
  transition: color var(--transition-fast);
}

.footer-link-muted:hover {
  color: rgba(255, 255, 255, 0.55);
}
</style>
