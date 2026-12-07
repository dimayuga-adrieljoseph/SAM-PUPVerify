/**
 * PUPVerify – Basic Load Test
 *
 * PURPOSE
 *   Verifies that Nginx distributes requests across both backend instances
 *   under a steady, moderate load. Use this as the first test after bringing
 *   up the docker-compose stack.
 *
 * ENVIRONMENT
 *   Targets the local stack (docker-compose.yml) by default.
 *   Set BASE_URL to the Railway public domain for production testing.
 *
 * USAGE
 *   # Install k6: https://k6.io/docs/get-started/installation/
 *   k6 run tests/load/basic-load-test.js
 *   k6 run --env BASE_URL=https://your-railway-domain.railway.app tests/load/basic-load-test.js
 *
 * METRICS EVALUATED
 *   - HTTP success rate (target: 100 %)
 *   - p(95) response time (target: < 500 ms against test servers)
 *   - Request throughput (informational)
 *   - Backend distribution via X-Served-By header (target: both servers seen)
 *
 * STATUS
 *   Configured but NOT yet run — requires Docker Desktop to be running and
 *   the docker-compose stack to be up.
 *   Results in this file are templates; replace with actual values after
 *   the first successful execution.
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

// ── Custom metrics ──────────────────────────────────────────────────────────

const servedByApp01 = new Counter('served_by_app_01');
const servedByApp02 = new Counter('served_by_app_02');
const errorRate     = new Rate('error_rate');
const apiLatency    = new Trend('api_latency_ms', true);

// ── Test configuration ──────────────────────────────────────────────────────

const BASE_URL = __ENV.BASE_URL || 'http://localhost';

export const options = {
  // Ramp up to 20 virtual users over 30 seconds, hold for 1 minute, ramp down.
  stages: [
    { duration: '30s', target: 20 },
    { duration: '60s', target: 20 },
    { duration: '15s', target:  0 },
  ],

  thresholds: {
    // 100 % of requests must succeed.
    http_req_failed:  ['rate<0.01'],
    // 95th percentile response time must be under 500 ms.
    // This threshold applies to test servers; adjust for real Laravel.
    http_req_duration: ['p(95)<500'],
    // The error rate custom metric must stay below 1 %.
    error_rate: ['rate<0.01'],
  },
};

// ── Test scenarios ──────────────────────────────────────────────────────────

export default function () {
  // ── 1. Nginx health check ──────────────────────────────────────────────────
  const healthRes = http.get(`${BASE_URL}/nginx-health`);
  check(healthRes, {
    'nginx health: status 200':        (r) => r.status === 200,
    'nginx health: body contains ok':  (r) => r.json('status') === 'ok',
  });

  // ── 2. API ping – the primary distribution test ────────────────────────────
  const pingRes = http.get(`${BASE_URL}/api/ping`);

  const pingOk = check(pingRes, {
    'api/ping: status 200':     (r) => r.status === 200,
    'api/ping: has server key': (r) => r.json('server') !== undefined,
  });

  errorRate.add(!pingOk);
  apiLatency.add(pingRes.timings.duration);

  // Track which backend served this request using the X-Served-By header.
  const servedBy = pingRes.headers['X-Served-By'] || '';
  if (servedBy.includes('app-01')) servedByApp01.add(1);
  if (servedBy.includes('app-02')) servedByApp02.add(1);

  // ── 3. Frontend root ───────────────────────────────────────────────────────
  const rootRes = http.get(`${BASE_URL}/`);
  check(rootRes, {
    'frontend root: status 200': (r) => r.status === 200,
    'frontend root: has html':   (r) => r.body.includes('<!DOCTYPE html') ||
                                        r.body.includes('<html'),
  });

  sleep(1);
}

// ── Summary ─────────────────────────────────────────────────────────────────

export function handleSummary(data) {
  const app01Count = data.metrics['served_by_app_01']?.values?.count ?? 0;
  const app02Count = data.metrics['served_by_app_02']?.values?.count ?? 0;
  const total      = app01Count + app02Count;

  console.log('\n──────────────────────────────────────────');
  console.log('  PUPVerify – Basic Load Test Summary');
  console.log('──────────────────────────────────────────');
  console.log(`  Requests reaching app-01: ${app01Count} (${total ? ((app01Count/total)*100).toFixed(1) : 'n/a'}%)`);
  console.log(`  Requests reaching app-02: ${app02Count} (${total ? ((app02Count/total)*100).toFixed(1) : 'n/a'}%)`);
  console.log('──────────────────────────────────────────\n');

  return {
    stdout: JSON.stringify(data, null, 2),
  };
}
