/**
 * PUPVerify – Availability / Failover Test
 *
 * PURPOSE
 *   Sends continuous requests while one backend is manually stopped, then
 *   restarted. Verifies that:
 *     1. Nginx continues serving requests when one backend is unavailable.
 *     2. Traffic is not lost beyond the passive failure-detection window
 *        (up to max_fails=3 requests may fail before Nginx stops sending to
 *        the downed backend — this is expected behavior for open-source Nginx).
 *     3. Both backends receive traffic again after recovery.
 *
 * MANUAL STEPS DURING THE TEST
 *   1. Start the docker-compose stack:
 *        docker compose up --build -d
 *   2. Run this test in a separate terminal:
 *        k6 run tests/load/availability-test.js
 *   3. While the test is running, stop one backend:
 *        docker compose stop app-01
 *      Observe that requests continue to succeed (served by app-02 only).
 *   4. Restart the downed backend:
 *        docker compose start app-01
 *      Observe that both backends receive traffic again.
 *
 * EXPECTED BEHAVIOR (open-source Nginx passive detection)
 *   - After app-01 stops, up to 3 requests may receive a 502 before Nginx
 *     marks app-01 as unavailable. This is the max_fails=3 window.
 *   - Once marked unavailable, Nginx routes 100% of traffic to app-02.
 *   - After 10 seconds (fail_timeout), Nginx tries app-01 again.
 *   - Once app-01 responds successfully, it re-enters the pool.
 *
 * STATUS
 *   Configured but NOT yet run. Document actual observations in this file
 *   after the first execution.
 *
 * ACTUAL RESULTS (fill in after running)
 *   Date:                    [not yet tested]
 *   Requests during failure: [n/a]
 *   Error count at failover: [n/a]
 *   Recovery time observed:  [n/a]
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate } from 'k6/metrics';

// ── Custom metrics ──────────────────────────────────────────────────────────

const servedByApp01    = new Counter('served_by_app_01');
const servedByApp02    = new Counter('served_by_app_02');
const errorCount       = new Counter('error_count');
const successRate      = new Rate('success_rate');
const serviceUnavailable = new Counter('service_unavailable_503');

// ── Configuration ───────────────────────────────────────────────────────────

const BASE_URL = __ENV.BASE_URL || 'http://localhost';

export const options = {
  // Run for 3 minutes at 5 VUs — enough time to perform the manual steps.
  vus:      5,
  duration: '3m',

  thresholds: {
    // Allow a small error window for the passive-detection transition period.
    // Up to 3 × number-of-VUs requests may fail when a backend is taken down.
    http_req_failed: ['rate<0.10'],
    success_rate:    ['rate>0.90'],
  },
};

// ── Test logic ───────────────────────────────────────────────────────────────

export default function () {
  const res = http.get(`${BASE_URL}/api/ping`, {
    tags: { name: 'availability-ping' },
  });

  const ok = check(res, {
    'status 200':    (r) => r.status === 200,
    'not 5xx':       (r) => r.status < 500,
    'not 503':       (r) => r.status !== 503,
  });

  successRate.add(ok ? 1 : 0);

  if (!ok) {
    errorCount.add(1);
    if (res.status === 503) serviceUnavailable.add(1);
  }

  const servedBy = res.headers['X-Served-By'] || '';
  if (servedBy.includes('app-01')) servedByApp01.add(1);
  if (servedBy.includes('app-02')) servedByApp02.add(1);

  // Short sleep to keep request rate manageable for manual observation.
  sleep(0.5);
}

export function handleSummary(data) {
  const app01Count  = data.metrics['served_by_app_01']?.values?.count    ?? 0;
  const app02Count  = data.metrics['served_by_app_02']?.values?.count    ?? 0;
  const errors      = data.metrics['error_count']?.values?.count         ?? 0;
  const unavailable = data.metrics['service_unavailable_503']?.values?.count ?? 0;
  const total       = app01Count + app02Count;
  const succRate    = ((data.metrics['success_rate']?.values?.rate ?? 0) * 100).toFixed(2);

  console.log('\n──────────────────────────────────────────────');
  console.log('  PUPVerify – Availability / Failover Summary');
  console.log('──────────────────────────────────────────────');
  console.log(`  app-01 served:          ${app01Count} (${total ? ((app01Count/total)*100).toFixed(1) : 'n/a'}%)`);
  console.log(`  app-02 served:          ${app02Count} (${total ? ((app02Count/total)*100).toFixed(1) : 'n/a'}%)`);
  console.log(`  Total errors:           ${errors}`);
  console.log(`  503 Service Unavailable: ${unavailable}`);
  console.log(`  Overall success rate:    ${succRate}%`);
  console.log('──────────────────────────────────────────────');
  console.log('  NOTE: A small error count during the failover');
  console.log('  transition is expected (passive detection window).');
  console.log('──────────────────────────────────────────────\n');

  return { stdout: JSON.stringify(data, null, 2) };
}
