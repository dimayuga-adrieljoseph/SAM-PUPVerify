/**
 * PUPVerify – Baseline Performance Test
 * 
 * PURPOSE:
 *   Establish baseline performance metrics under minimal load.
 *   This test determines the system's response characteristics when
 *   not under stress, providing a reference point for comparison.
 * 
 * ENVIRONMENT:
 *   Local Docker Compose stack (default)
 *   Set BASE_URL for Railway testing
 * 
 * USAGE:
 *   k6 run testing/k6/baseline-test.js
 *   k6 run testing/k6/baseline-test.js --out json=testing/results/raw/baseline-$(date +%Y%m%d-%H%M%S).json
 * 
 * METRICS COLLECTED:
 *   - Total requests
 *   - Requests per second (RPS)
 *   - Average response time
 *   - Median (p50) response time
 *   - p90 and p95 response times
 *   - Maximum response time
 *   - HTTP error rate
 *   - Instance distribution (app-01 vs app-02)
 * 
 * SUCCESS CRITERIA:
 *   - 0% HTTP errors
 *   - p95 response time < 500ms
 *   - Both instances receive traffic
 * 
 * @author Member 4 – Performance & Testing Engineer
 * @date December 10, 2024
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';
import { CONFIG, ENDPOINTS, buildUrl, extractInstanceId, isApp01, isApp02, formatSummary, healthChecks, pingChecks } from './config.js';

// ══════════════════════════════════════════════════════════════════════════════
// CUSTOM METRICS
// ══════════════════════════════════════════════════════════════════════════════

const servedByApp01 = new Counter('served_by_app_01');
const servedByApp02 = new Counter('served_by_app_02');
const errorRate = new Rate('error_rate');
const apiLatency = new Trend('api_latency_ms', true);
const nginxLatency = new Trend('nginx_latency_ms', true);

// ══════════════════════════════════════════════════════════════════════════════
// TEST CONFIGURATION
// ══════════════════════════════════════════════════════════════════════════════

const profile = CONFIG.profiles.baseline;

export const options = {
  stages: [
    { duration: profile.rampUp, target: profile.vus },
    { duration: profile.duration, target: profile.vus },
    { duration: profile.rampDown, target: 0 },
  ],
  
  thresholds: {
    'http_req_failed': [`rate<${CONFIG.thresholds.baseline.errorRate}`],
    'http_req_duration': [`p(95)<${CONFIG.thresholds.baseline.p95ResponseTime}`],
    'error_rate': [`rate<${CONFIG.thresholds.baseline.errorRate}`],
    'api_latency_ms': [`p(95)<${CONFIG.thresholds.baseline.p95ResponseTime}`],
  },
  
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)', 'p(99)'],
};

// ══════════════════════════════════════════════════════════════════════════════
// TEST SCENARIO
// ══════════════════════════════════════════════════════════════════════════════

export default function () {
  const baseUrl = CONFIG.baseUrl;
  
  // ────────────────────────────────────────────────────────────────────────────
  // 1. Nginx Health Check
  // ────────────────────────────────────────────────────────────────────────────
  
  const nginxHealthRes = http.get(buildUrl(ENDPOINTS.nginxHealth, baseUrl));
  
  const nginxHealthOk = check(nginxHealthRes, healthChecks);
  
  if (nginxHealthOk) {
    nginxLatency.add(nginxHealthRes.timings.duration);
  } else {
    errorRate.add(1);
  }
  
  // ────────────────────────────────────────────────────────────────────────────
  // 2. API Ping (Primary Distribution Test)
  // ────────────────────────────────────────────────────────────────────────────
  
  const pingRes = http.get(buildUrl(ENDPOINTS.apiHealth, baseUrl));
  
  const pingOk = check(pingRes, pingChecks);
  
  if (pingOk) {
    apiLatency.add(pingRes.timings.duration);
    
    // Track instance distribution
    if (isApp01(pingRes)) {
      servedByApp01.add(1);
    } else if (isApp02(pingRes)) {
      servedByApp02.add(1);
    }
  } else {
    errorRate.add(1);
  }
  
  // ────────────────────────────────────────────────────────────────────────────
  // 3. Frontend Root
  // ────────────────────────────────────────────────────────────────────────────
  
  const rootRes = http.get(buildUrl(ENDPOINTS.publicHome, baseUrl));
  
  const rootOk = check(rootRes, {
    'frontend: status 200': (r) => r.status === 200,
    'frontend: has html': (r) => r.body && (
      r.body.includes('<!DOCTYPE html') || 
      r.body.includes('<html') ||
      r.body.includes('<!doctype html')
    ),
  });
  
  if (!rootOk) {
    errorRate.add(1);
  }
  
  // Small pause between iterations
  sleep(0.5);
}

// ══════════════════════════════════════════════════════════════════════════════
// SUMMARY HANDLER
// ══════════════════════════════════════════════════════════════════════════════

export function handleSummary(data) {
  const app01Count = data.metrics['served_by_app_01']?.values?.count ?? 0;
  const app02Count = data.metrics['served_by_app_02']?.values?.count ?? 0;
  const total = app01Count + app02Count;
  
  const totalRequests = data.metrics['http_reqs']?.values?.count ?? 0;
  const duration = data.metrics['http_req_duration']?.values;
  const failedRate = data.metrics['http_req_failed']?.values?.rate ?? 0;
  
  console.log('\n' + '═'.repeat(80));
  console.log('  PUPVerify – BASELINE PERFORMANCE TEST SUMMARY');
  console.log('═'.repeat(80));
  console.log(`  Test Environment: ${CONFIG.baseUrl}`);
  console.log(`  Virtual Users: ${profile.vus}`);
  console.log(`  Test Duration: ${profile.duration}`);
  console.log('─'.repeat(80));
  console.log('  PERFORMANCE METRICS:');
  console.log(`    Total Requests: ${totalRequests}`);
  console.log(`    HTTP Error Rate: ${(failedRate * 100).toFixed(2)}%`);
  if (duration) {
    console.log(`    Average Response Time: ${duration.avg?.toFixed(2)} ms`);
    console.log(`    Median (p50): ${duration['p(50)']?.toFixed(2)} ms`);
    console.log(`    90th Percentile (p90): ${duration['p(90)']?.toFixed(2)} ms`);
    console.log(`    95th Percentile (p95): ${duration['p(95)']?.toFixed(2)} ms`);
    console.log(`    Maximum Response Time: ${duration.max?.toFixed(2)} ms`);
  }
  console.log('─'.repeat(80));
  console.log('  LOAD DISTRIBUTION:');
  console.log(`    Requests to app-01: ${app01Count} (${total ? ((app01Count/total)*100).toFixed(2) : '0.00'}%)`);
  console.log(`    Requests to app-02: ${app02Count} (${total ? ((app02Count/total)*100).toFixed(2) : '0.00'}%)`);
  console.log(`    Total Distributed: ${total}`);
  console.log('─'.repeat(80));
  
  // Determine test result
  const passed = failedRate < CONFIG.thresholds.baseline.errorRate && 
                 (duration?.['p(95)'] ?? 0) < CONFIG.thresholds.baseline.p95ResponseTime &&
                 app01Count > 0 && app02Count > 0;
  
  console.log(`  TEST RESULT: ${passed ? '✓ PASSED' : '✗ FAILED'}`);
  console.log('═'.repeat(80) + '\n');
  
  return {
    'stdout': JSON.stringify(data, null, 2),
    'testing/results/summaries/baseline-summary.txt': formatSummary(data, 'Baseline Performance Test'),
  };
}
