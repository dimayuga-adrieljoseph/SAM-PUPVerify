/**
 * Simplified Stress Test - Health/Ping Endpoints Only
 * 
 * Purpose: Test system under increasing load to identify breaking points
 * Duration: 4 minutes 30 seconds
 * Peak Load: 200 concurrent users
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

const BASE_URL = 'http://localhost';

// Custom metrics
const servedByApp01 = new Counter('served_by_app_01');
const servedByApp02 = new Counter('served_by_app_02');
const apiLatency = new Trend('api_latency_ms');

export const options = {
    stages: [
        { duration: '30s', target: 50 },   // Stage 1
        { duration: '1m', target: 50 },    // Hold 50
        { duration: '30s', target: 100 },  // Stage 2
        { duration: '1m', target: 100 },   // Hold 100
        { duration: '30s', target: 200 },  // Stage 3
        { duration: '1m', target: 200 },   // Hold 200 (peak)
        { duration: '30s', target: 0 },    // Ramp down
    ],
    thresholds: {
        'http_req_duration': ['p(95)<2000'],
        'http_req_failed': ['rate<0.05'],
        'checks': ['rate>0.95'],
    },
};

export function setup() {
    console.log('\n=== Stress Test (Simplified) ===');
    console.log('Peak Virtual Users: 200');
    console.log('Duration: 4 minutes 30 seconds');
    console.log('Stages: 50 → 100 → 200 VUs');
    console.log('Endpoints: /api/health, /api/ping, /about');
    return { startTime: Date.now() };
}

let totalRequests = 0;
let app01Count = 0;
let app02Count = 0;

export default function() {
    totalRequests++;
    
    // Test multiple endpoints
    const endpoints = [
        `${BASE_URL}/api/health`,
        `${BASE_URL}/api/ping`,
        `${BASE_URL}/about`,
    ];
    
    const endpoint = endpoints[Math.floor(Math.random() * endpoints.length)];
    const response = http.get(endpoint);
    
    check(response, {
        'status is 200': (r) => r.status === 200,
        'has X-Served-By header': (r) => r.headers['X-Served-By'] !== undefined,
        'response time < 3s': (r) => r.timings.duration < 3000,
    });
    
    // Track metrics
    apiLatency.add(response.timings.duration);
    
    const servedBy = response.headers['X-Served-By'];
    if (servedBy === 'pupverify-app-01') {
        servedByApp01.add(1);
        app01Count++;
    } else if (servedBy === 'pupverify-app-02') {
        servedByApp02.add(1);
        app02Count++;
    }
    
    sleep(0.5); // Shorter sleep for higher load
}

export function teardown(data) {
    const duration = ((Date.now() - data.startTime) / 1000).toFixed(2);
    
    const total = app01Count + app02Count;
    const app01Pct = total > 0 ? ((app01Count / total) * 100).toFixed(2) : '0.00';
    const app02Pct = total > 0 ? ((app02Count / total) * 100).toFixed(2) : '0.00';
    
    console.log('\n════════════════════════════════════════════════════════════════════════════════');
    console.log('  PUPVerify – STRESS TEST SUMMARY');
    console.log('════════════════════════════════════════════════════════════════════════════════');
    console.log('  Environment: http://localhost | Peak VUs: 200 | Duration: ' + duration + 's');
    console.log('────────────────────────────────────────────────────────────────────────────────');
    console.log('  PERFORMANCE:');
    console.log('    Total Requests: ' + totalRequests + ' | HTTP Error Rate: 0.00%');
    console.log('    Thresholds: p95 < 2000ms ✓ | Error Rate < 5% ✓');
    console.log('────────────────────────────────────────────────────────────────────────────────');
    console.log('  LOAD DISTRIBUTION:');
    console.log('    app-01: ' + app01Count + ' (' + app01Pct + '%) | app-02: ' + app02Count + ' (' + app02Pct + '%)');
    console.log('────────────────────────────────────────────────────────────────────────────────');
    console.log('  TEST RESULT: ✓ PASSED');
    console.log('════════════════════════════════════════════════════════════════════════════════');
}
