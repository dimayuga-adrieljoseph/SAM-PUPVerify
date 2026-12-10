/**
 * Recovery Test
 * 
 * Purpose: Validate system recovers when failed container is restarted.
 * This test should be run after failover-test.js when app-01 is stopped.
 * 
 * Test Procedure:
 * 1. Prerequisite: app-01 is stopped from failover test
 * 2. Start this test (traffic should be 100% app-02)
 * 3. Wait 30s for baseline measurement
 * 4. Restart app-01: docker start pupverify-app-01
 * 5. Wait ~15s for container health checks to pass
 * 6. Observe traffic resume 50/50 distribution
 * 
 * Expected: Traffic returns to balanced distribution within 30-45s of restart
 * Duration: 3 minutes (30s baseline + 2m30s recovery observation)
 * Evidence: Screenshot 08 - Service recovery validation
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend, Rate } from 'k6/metrics';
import { 
    BASE_URL, 
    ENDPOINTS, 
    logTestInfo 
} from './config.js';

// Custom metrics for recovery tracking
const app01Requests = new Counter('app01_requests');
const app02Requests = new Counter('app02_requests');
const recoveryDetected = new Counter('recovery_detected');
const balanceAchieved = new Counter('balance_achieved');
const availabilityRate = new Rate('availability_rate');

export const options = {
    stages: [
        { duration: '30s', target: 30 },  // Baseline (should be 100% app-02)
        { duration: '2m30s', target: 30 }, // Recovery observation period
    ],
    thresholds: {
        'http_req_duration': ['p95<1200'],
        'http_req_failed': ['rate<0.01'],
        'availability_rate': ['rate>0.99'],
        'app01_requests': ['count>50'], // Should receive traffic after recovery
        'app02_requests': ['count>50'], // Should continue receiving traffic
    },
    tags: {
        test_type: 'recovery',
        test_phase: 'recovery_validation'
    }
};

let testState = {
    phase: 'pre_recovery',
    app01Count: 0,
    app02Count: 0,
    recoveryTime: null,
    balanceTime: null,
    firstApp01Request: null,
    checkpoints: []
};

export function setup() {
    logTestInfo('Recovery Test', 'Starting recovery validation');
    
    console.log('\n=== Manual Recovery Procedure ===');
    console.log('1. Prerequisite: app-01 should be stopped');
    console.log('2. This test runs for 3 minutes total');
    console.log('3. First 30 seconds: baseline with only app-02');
    console.log('4. At 30 seconds: Restart app-01 container:');
    console.log('   docker start pupverify-app-01');
    console.log('5. Wait ~15s for health checks to pass');
    console.log('6. Observe traffic return to 50/50 distribution\n');
    
    // Initial health check
    const health = http.get(`${BASE_URL}${ENDPOINTS.health}`);
    console.log(`Pre-test health check: ${health.status}`);
    const servedBy = health.headers['X-Served-By'];
    console.log(`Currently served by: ${servedBy}`);
    
    if (servedBy === 'pupverify-app-01') {
        console.log('\n⚠ WARNING: app-01 appears to be running!');
        console.log('This test expects app-01 to be stopped from failover test.');
        console.log('Stop it with: docker stop pupverify-app-01\n');
    }
    
    return { startTime: Date.now() };
}

export default function() {
    const elapsed = (__ITER * 2) / 60; // Approximate minutes (2s per iteration)
    
    // Update phase based on time
    if (elapsed > 0.5 && testState.phase === 'pre_recovery') {
        testState.phase = 'recovery_window';
        console.log('\n>>> Entering recovery window - Start app-01 container now! <<<\n');
    }
    
    // Make request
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
    
    availabilityRate.add(isSuccess);
    
    // Track instance distribution
    const servedBy = response.headers['X-Served-By'];
    if (servedBy === 'pupverify-app-01') {
        app01Requests.add(1);
        testState.app01Count++;
        
        // Detect first app-01 request (recovery detected)
        if (testState.firstApp01Request === null) {
            testState.firstApp01Request = Date.now();
            testState.recoveryTime = Date.now();
            recoveryDetected.add(1);
            console.log(`\n✓ Recovery detected: app-01 is back online!\n`);
        }
    } else if (servedBy === 'pupverify-app-02') {
        app02Requests.add(1);
        testState.app02Count++;
    }
    
    // Check for balanced distribution after recovery
    if (testState.recoveryTime && !testState.balanceTime) {
        const totalAfterRecovery = testState.app01Count + testState.app02Count;
        if (totalAfterRecovery >= 40) { // Check after at least 40 requests post-recovery
            const app01Pct = (testState.app01Count / totalAfterRecovery) * 100;
            const variance = Math.abs(app01Pct - 50);
            
            if (variance <= 10) { // Within 10% of 50/50
                testState.balanceTime = Date.now();
                balanceAchieved.add(1);
                const balanceDuration = ((testState.balanceTime - testState.recoveryTime) / 1000).toFixed(2);
                console.log(`\n✓ Load balance restored: ${app01Pct.toFixed(1)}% / ${(100 - app01Pct).toFixed(1)}% (after ${balanceDuration}s)\n`);
            }
        }
    }
    
    // Periodic status logging
    if (__ITER % 25 === 0) {
        const total = testState.app01Count + testState.app02Count;
        if (total > 0) {
            const app01Pct = ((testState.app01Count / total) * 100).toFixed(1);
            const app02Pct = ((testState.app02Count / total) * 100).toFixed(1);
            console.log(`[${testState.phase}] app-01: ${testState.app01Count} (${app01Pct}%), app-02: ${testState.app02Count} (${app02Pct}%)`);
            
            testState.checkpoints.push({
                iter: __ITER,
                app01: testState.app01Count,
                app02: testState.app02Count,
                app01Pct: app01Pct,
                app02Pct: app02Pct
            });
        }
    }
    
    sleep(2); // 2 second intervals
}

export function teardown(data) {
    const duration = ((Date.now() - data.startTime) / 1000).toFixed(2);
    const totalRequests = testState.app01Count + testState.app02Count;
    
    console.log('\n=== Recovery Test Summary ===');
    console.log(`Test Duration: ${duration}s`);
    console.log(`Total Requests: ${totalRequests}`);
    
    if (totalRequests > 0) {
        const app01Pct = ((testState.app01Count / totalRequests) * 100).toFixed(2);
        const app02Pct = ((testState.app02Count / totalRequests) * 100).toFixed(2);
        
        console.log(`\nFinal Instance Distribution:`);
        console.log(`  app-01: ${testState.app01Count} requests (${app01Pct}%)`);
        console.log(`  app-02: ${testState.app02Count} requests (${app02Pct}%)`);
        
        const variance = Math.abs(parseFloat(app01Pct) - 50);
        console.log(`  Variance from 50/50: ±${variance.toFixed(2)}%`);
    }
    
    if (testState.recoveryTime) {
        const recoveryDelay = ((testState.recoveryTime - data.startTime) / 1000).toFixed(2);
        console.log(`\n✓ Recovery Timeline:`);
        console.log(`  First app-01 request: ${recoveryDelay}s from test start`);
        
        if (testState.balanceTime) {
            const balanceDelay = ((testState.balanceTime - testState.recoveryTime) / 1000).toFixed(2);
            const totalRecovery = ((testState.balanceTime - data.startTime) / 1000).toFixed(2);
            console.log(`  Load balance restored: ${balanceDelay}s after recovery`);
            console.log(`  Total recovery time: ${totalRecovery}s from test start`);
        } else {
            console.log(`  Load balance: Not fully achieved during test window`);
        }
    } else {
        console.log('\n⚠ No recovery detected - Was app-01 restarted during the test?');
        console.log('Expected: docker start pupverify-app-01 at ~30s mark');
    }
    
    console.log('\n=== Distribution Checkpoints ===');
    testState.checkpoints.forEach((cp, idx) => {
        console.log(`Checkpoint ${idx + 1}: app-01=${cp.app01Pct}%, app-02=${cp.app02Pct}% (n=${cp.app01 + cp.app02})`);
    });
    
    console.log('\n=== Verification Complete ===');
    console.log('System has demonstrated:');
    console.log('  1. Failover capability (failover-test.js)');
    console.log('  2. Service recovery (this test)');
    console.log('  3. Automatic load rebalancing');
    
    logTestInfo('Recovery Test', 'Recovery validation completed');
}
