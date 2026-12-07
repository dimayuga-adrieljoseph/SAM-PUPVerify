/**
 * General utility helpers.
 */

/**
 * Return a promise that resolves after `ms` milliseconds.
 * Used by mock services to simulate network latency.
 */
export function delay(ms = 500) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

/**
 * Format a date string to a readable format.
 * @param {string} dateStr  ISO date string
 * @param {Intl.DateTimeFormatOptions} [options]
 */
export function formatDate(dateStr, options = { year: 'numeric', month: 'long', day: 'numeric' }) {
  if (!dateStr) return '—';
  return new Intl.DateTimeFormat('en-PH', options).format(new Date(dateStr));
}

/**
 * Format a datetime string to a readable format including time.
 */
export function formatDateTime(dateStr) {
  if (!dateStr) return '—';
  return new Intl.DateTimeFormat('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(dateStr));
}

/**
 * Map a result status code to its display label.
 */
export const STATUS_LABELS = {
  PASSED:  'Passed',
  FAILED:  'Failed',
  PENDING: 'Pending',
  ON_HOLD: 'On Hold',
};

/**
 * Map a result status to its Tailwind CSS classes.
 */
export const STATUS_CLASSES = {
  PASSED:  'bg-green-100 text-green-800 border border-green-200',
  FAILED:  'bg-red-100 text-red-800 border border-red-200',
  PENDING: 'bg-yellow-100 text-yellow-800 border border-yellow-200',
  ON_HOLD: 'bg-gray-100 text-gray-700 border border-gray-300',
};

/**
 * Map an examination status to Tailwind CSS badge classes.
 */
export const EXAM_STATUS_CLASSES = {
  draft:     'bg-gray-100 text-gray-600',
  scheduled: 'bg-blue-100 text-blue-700',
  published: 'bg-green-100 text-green-700',
  archived:  'bg-yellow-100 text-yellow-700',
};

/**
 * Truncate a string to a maximum length.
 */
export function truncate(str, max = 80) {
  if (!str) return '';
  return str.length > max ? str.slice(0, max) + '…' : str;
}

/**
 * Map a user role to its display label.
 */
export const ROLE_LABELS = {
  super_admin: 'Super Admin',
  admin:       'Admin',
  staff:       'Staff',
};
