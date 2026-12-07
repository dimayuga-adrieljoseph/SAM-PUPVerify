<template>
  <RouterLink
    :to="to"
    class="sidebar-link"
    :class="{ 'is-active': isActive }"
    :aria-current="isActive ? 'page' : undefined"
  >
    <span class="sidebar-link-indicator" aria-hidden="true"></span>
    <span class="sidebar-link-icon" aria-hidden="true">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPath" />
      </svg>
    </span>
    <span class="sidebar-link-label">{{ label }}</span>
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';

const props = defineProps({
  to:    { type: String, required: true },
  icon:  { type: String, default: 'circle' },
  label: { type: String, required: true },
});

const route = useRoute();
const isActive = computed(() => route.path.startsWith(props.to));

const ICONS = {
  grid:         'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
  users:        'M17 20h5v-2a4 4 0 00-5.293-3.773M15 20H7m8 0v-2a5 5 0 00-10 0v2m10 0H7m-5 0v-2a4 4 0 015.293-3.773M9 7a4 4 0 118 0 4 4 0 01-8 0z',
  clipboard:    'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
  'check-square': 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  bell:         'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
  list:         'M4 6h16M4 10h16M4 14h16M4 18h16',
  shield:       'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  settings:     'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
  circle:       'M12 22a10 10 0 100-20 10 10 0 000 20z',
};

const iconPath = computed(() => ICONS[props.icon] ?? ICONS.circle);
</script>

<style scoped>
.sidebar-link {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.55rem 0.75rem;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
  font-weight: 500;
  color: rgba(255, 255, 255, 0.65);
  text-decoration: none;
  position: relative;
  transition: background var(--transition-fast), color var(--transition-fast);
  overflow: hidden;
}

.sidebar-link:hover {
  background: rgba(255, 255, 255, 0.10);
  color: rgba(255, 255, 255, 0.90);
}

.sidebar-link.is-active {
  background: rgba(255, 255, 255, 0.14);
  color: #FFFFFF;
  font-weight: 600;
}

.sidebar-link-indicator {
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%) scaleY(0);
  width: 3px;
  height: 60%;
  background: var(--color-gold);
  border-radius: 0 2px 2px 0;
  transition: transform var(--transition-spring);
}

.sidebar-link.is-active .sidebar-link-indicator {
  transform: translateY(-50%) scaleY(1);
}

.sidebar-link-icon {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0.75;
  transition: opacity var(--transition-fast);
}

.sidebar-link.is-active .sidebar-link-icon,
.sidebar-link:hover .sidebar-link-icon {
  opacity: 1;
}

.sidebar-link-label {
  flex: 1;
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
