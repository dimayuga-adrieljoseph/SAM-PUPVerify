/**
 * Failover Test
 * 
 * Purpose: Validate system continues serving requests when one container fails.
 * This test should be run while manually stopping one app container.
 * 
 * Test Procedure:
 * 1. Start this test
 * 2. Wait for 30s baseline period
 * 3. Manually stop app-01: docker stop pupverify-app-01
 * 4. Observe requests shift 100% to app-02
 * 5. System should maintain availability with minimal errors
 * 
 * Expected: <1% error rate, all requests route to remaining instance
 * Duration: 3 minutes (30s baseline + 2m30s failover observation)
 * Evidence: Screenshot 07 - Container failover simulation
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend, Rate } from 'k6/metrics';
import { 
    BASE_URL, 
    ENDPOINTS, 
    logTestInfo 
} from './config.js';

// Custom metrics for failover tracking
const app01Requests = new Counter('app01_requests');
const app02Requests = new Counter('app02_requests');
const failoverDetected = new Counter('failover_detected');
const availabilityRate = new Rate('availability_rate');

export const options = {
    stages: [
        { duration: '30s', target: 30 },  // Baseline with both instances
        { duration: '2m30s', target: 30 }, // Failover observation period
    ],
    thresholds: {
        'http_req_duration': ['p95<1500'],
        'http_req_failed': ['rate<0.01'], // Less than 1% errors during failover
        'availability_rate': ['rate>0.99'], // 99%+ availability
    },
    tags: {
        test_type: 'failover',
        test_phase: 'resilience_validation'
    }
};

let testState = {
    phase: 'baseline',
    app01Count: 0,
    app02Count: 0,
    failoverTime: null,
    consecutiveApp02: 0,
    lastInstance: null
};

export function setup() {
    logTestInfo('Failover Test', 'Starting failover validation');
    
    console.log('\n=== Manual Failover Procedure ===');
    console.log('1. This test runs for 3 minutes total');
    console.log('2. First 30 seconds: baseline with both containers');
    console.log('3. At 30 seconds: Stop app-01 container:');
    console.log('   docker stop pupverify-app-01');
    console.log('4. Observe traffic shift to app-02');
    console.log('5. System should maintain availability\n');
    
    // Health check
    const health = http.get(`${BASE_URL}${ENDPOINTS.health}`);
    console.log(`Pre-test health check: ${health.status}`);
    
    return { startTime: Date.now() };
}

export default function() {
    const elapsed = (__ITER * 2) / 60; // Approximate minutes (2s per iteration)
    
    // Update phase based on time
    if (elapsed > 0.5 && testState.phase === 'baseline') {
        testState.phase = 'failover_window';
        console.log('\n>>> Entering failover window - Stop app-01 container now! <<<\n');
    }
    
    // Make request to various endpoints
    const endpoints = [
        ENDPOINTS.home,
        ENDPOINTS.health,
        ENDPOINTS.ping
    ];
    
    const endpoint = endpoints[Math.floor(Math.random() * endpoints.length)];
    const response = http.get(`${BASE_URL}${endpoint}`, {
        tags: { 
            endpoint: endpoint,
            phase: testState.phase
        }
    });
    
    const isSuccess = check(response, {
        'status is 200': (r) => r.status === 200,
        'has X-Served-By header': (r) => r.headers['X-Served-By'] !== undefined,
        'response time acceptable': (r) => r.timings.duration < 2000
    });
    
    // Track availability
    availabilityRate.add(isSuccess);
    
    // Track instance distribution
    const servedBy = response.headers['X-Served-By'];
    if (servedBy === 'pupverify-app-01') {
        app01Requests.add(1);
        testState.app01Count++;
        testState.consecutiveApp02 = 0;
    } else if (servedBy === 'pupverify-app-02') {
        app02Requests.add(1);
        testState.app02Count++;
        testState.consecutiveApp02++;
        
        // Detect potential failover (20+ consecutive app-02 requests after baseline)
        if (testState.phase === 'failover_window' && 
            testState.consecutiveApp02 === 20 && 
            testState.failoverTime === null) {
            testState.failoverTime = Date.now();
            failoverDetected.add(1);
            console.log(`\n✓ Failover detected: Traffic shifted to app-02 (after ${testState.app01Count} app-01 requests)\n`);
        }
    }
    
    // Log distribution periodically
    if (__ITER % 50 === 0) {
        const total = testState.app01Count + testState.app02Count;
        if (total > 0) {
            console.log(`[${testState.phase}] app-01: ${testState.app01Count}, app-02: ${testState.app02Count} (${testState.consecutiveApp02} consecutive app-02)`);
        }
    }
    
    testState.lastInstance = servedBy;
    sleep(2); // 2 second intervals for steady observation
}

export function teardown(data) {
    const duration = ((Date.now() - data.startTime) / 1000).toFixed(2);
    const totalRequests = testState.app01Count + testState.app02Count;
    
    console.log('\n=== Failover Test Summary ===');
    console.log(`Test Duration: ${duration}s`);
    console.log(`Total Requests: ${totalRequests}`);
    
    if (totalRequests > 0) {
        const app01Pct = ((testState.app01Count / totalRequests) * 100).toFixed(2);
        const app02Pct = ((testState.app02Count / totalRequests) * 100).toFixed(2);
        
        console.log(`\nInstance Distribution:`);
        console.log(`  app-01: ${testState.app01Count} requests (${app01Pct}%)`);
        console.log(`  app-02: ${testState.app02Count} requests (${app02Pct}%)`);
    }
    
    if (testState.failoverTime) {
        const failoverElapsed = ((testState.failoverTime - data.startTime) / 1000).toFixed(2);
        console.log(`\n✓ Failover detected at ${failoverElapsed}s`);
        console.log(`  Pre-failover: ${testState.app01Count} requests to app-01`);
        console.log(`  Post-failover: Traffic shifted to app-02`);
    } else {
        console.log('\n⚠ No failover detected - Was app-01 stopped during the test?');
    }
    
    console.log('\n=== Next Steps ===');
    console.log('1. Check container status: docker ps -a');
    console.log('2. Review Nginx logs: docker logs pupverify-nginx');
    console.log('3. Proceed to recovery test: start app-01 and run recovery-test.js');
    
    logTestInfo('Failover Test', 'Failover validation completed');
}
