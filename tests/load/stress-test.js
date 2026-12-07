/**
 * PUPVerify – Stress Test
 *
 * PURPOSE
 *   Pushes traffic well beyond expected production levels to find the point
 *   at which the Nginx + backend stack degrades. Useful for capacity planning
 *   and identifying error patterns under load.
 *
 * NOTE
 *   Run this test ONLY against test servers or a staging environment.
 *   Do not run it against production without prior approval.
 *
 * USAGE
 *   k6 run tests/load/stress-test.js
 *   k6 run --env BASE_URL=https://staging.railway.app tests/load/stress-test.js
 *
 * STATUS
 *   Configured but NOT yet run. Requires a running docker-compose stack.
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

// ── Custom metrics ──────────────────────────────────────────────────────────

const servedByApp01 = new Counter('served_by_app_01');
const servedByApp02 = new Counter('served_by_app_02');
const errorRate     = new Rate('error_rate');
const apiLatency    = new Trend('api_latency_ms', true);

// ── Configuration ───────────────────────────────────────────────────────────

const BASE_URL = __ENV.BASE_URL || 'http://localhost';

export const options = {
  stages: [
    // Warm-up
    { duration: '1m',  target: 20  },
    // Ramp to moderate load
    { duration: '2m',  target: 50  },
    // Ramp to high load
    { duration: '2m',  target: 100 },
    // Peak stress
    { duration: '3m',  target: 200 },
    // Cool-down
    { duration: '1m',  target:   0 },
  ],

  thresholds: {
    // Allow slightly higher error rate under extreme load.
    http_req_failed:   ['rate<0.05'],
    // p(95) must stay under 2 seconds even at peak.
    http_req_duration: ['p(95)<2000'],
    error_rate:        ['rate<0.05'],
  },
};

// ── Test logic ───────────────────────────────────────────────────────────────

export default function () {
  const pingRes = http.get(`${BASE_URL}/api/ping`);

  const ok = check(pingRes, {
    'status 200':     (r) => r.status === 200,
    'not 5xx error':  (r) => r.status < 500,
  });

  errorRate.add(!ok);
  apiLatency.add(pingRes.timings.duration);

  const servedBy = pingRes.headers['X-Served-By'] || '';
  if (servedBy.includes('app-01')) servedByApp01.add(1);
  if (servedBy.includes('app-02')) servedByApp02.add(1);

  // No sleep — maximum throughput test.
}

export function handleSummary(data) {
  const app01Count = data.metrics['served_by_app_01']?.values?.count ?? 0;
  const app02Count = data.metrics['served_by_app_02']?.values?.count ?? 0;
  const total      = app01Count + app02Count;

  console.log('\n──────────────────────────────────────────');
  console.log('  PUPVerify – Stress Test Summary');
  console.log('──────────────────────────────────────────');
  console.log(`  app-01: ${app01Count} requests (${total ? ((app01Count/total)*100).toFixed(1) : 'n/a'}%)`);
  console.log(`  app-02: ${app02Count} requests (${total ? ((app02Count/total)*100).toFixed(1) : 'n/a'}%)`);
  const p95 = data.metrics['http_req_duration']?.values?.['p(95)'] ?? 'n/a';
  const errRate = ((data.metrics['error_rate']?.values?.rate ?? 0) * 100).toFixed(2);
  console.log(`  p(95) latency: ${typeof p95 === 'number' ? p95.toFixed(0) + ' ms' : p95}`);
  console.log(`  Error rate:    ${errRate}%`);
  console.log('──────────────────────────────────────────\n');

  return { stdout: JSON.stringify(data, null, 2) };
}
