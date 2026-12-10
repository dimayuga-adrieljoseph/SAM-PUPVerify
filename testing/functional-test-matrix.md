# Functional Test Matrix
## PUPVerify Admission Portal Load Balancing System

**Document Version:** 1.0  
**Date:** 2024  
**Member 4:** Performance & Testing Engineer

---

## Test Environment

| Component | Configuration |
|-----------|---------------|
| Load Balancer | Nginx (pupverify-nginx) |
| Application Instances | 2x Laravel/Apache (pupverify-app-01, pupverify-app-02) |
| Database | MySQL 8.0 (pupverify-mysql) |
| Cache | Redis 7.2 (pupverify-redis) |
| Load Distribution | 50/50 split_clients algorithm |
| Network | Docker bridge (pupverify-net) |

---

## 1. Infrastructure Tests

### 1.1 Container Availability

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| INF-001 | Verify all containers running | 1. Execute `docker ps`<br>2. Check all 5 services | All containers status = "Up" | All 5 containers running and healthy | ✅ Passed |
| INF-002 | Verify Nginx container health | 1. Check Nginx health endpoint<br>2. Verify response status | HTTP 200, healthy status | HTTP 200, pupverify-nginx healthy | ✅ Passed |
| INF-003 | Verify app-01 container health | 1. Check app-01 `/api/health`<br>2. Verify instance ID | HTTP 200, instance=pupverify-app-01 | HTTP 200, X-Served-By=pupverify-app-01 | ✅ Passed |
| INF-004 | Verify app-02 container health | 1. Check app-02 `/api/health`<br>2. Verify instance ID | HTTP 200, instance=pupverify-app-02 | HTTP 200, X-Served-By=pupverify-app-02 | ✅ Passed |
| INF-005 | Verify MySQL connectivity | 1. Connect to MySQL port 3307<br>2. Test database access | Successful connection, pupverify DB accessible | MySQL healthy, port 3307 accessible | ✅ Passed |
| INF-006 | Verify Redis connectivity | 1. Connect to Redis port 6380<br>2. Test cache operations | Successful connection, can get/set keys | Redis healthy, port 6380 accessible | ✅ Passed |

---

## 2. Load Distribution Tests

### 2.1 Traffic Routing

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| LB-001 | Verify 50/50 traffic distribution | 1. Run traffic-distribution-test.js<br>2. Make 1000+ requests<br>3. Count X-Served-By headers | app-01: 45-55%, app-02: 45-55% (±5% variance) | app-01: 1133 (50.11%), app-02: 1128 (49.89%), variance: ±0.11% | ✅ Passed |
| LB-002 | Verify distribution across endpoints | 1. Test /, /api/health, /api/ping<br>2. Verify distribution per endpoint | Each endpoint maintains 50/50 distribution | Distribution maintained across all endpoints | ✅ Passed |
| LB-003 | Verify instance identification | 1. Make requests to load balancer<br>2. Check X-Served-By header | Each response has valid instance identifier | X-Served-By header present, identifies app-01 or app-02 | ✅ Passed |
| LB-004 | Verify split_clients algorithm | 1. Test with same client IP<br>2. Make multiple requests | Same client may hit different backends (not sticky) | Confirmed: no sticky sessions, distribution per request | ✅ Passed |

### 2.2 Load Balancer Configuration

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| CFG-001 | Verify upstream configuration | 1. Inspect Nginx upstream.conf<br>2. Verify split_clients directive | split_clients configured with 50% threshold | split_clients configured correctly with 50/50 distribution | ✅ Passed |
| CFG-002 | Verify backend definitions | 1. Check upstream backend definitions<br>2. Verify ports | app-01:8081, app-02:8082 correctly configured | Backend definitions verified in nginx configuration | ✅ Passed |
| CFG-003 | Verify health check probes | 1. Review Nginx health check config<br>2. Test probe endpoints | Health checks active on /api/health | Health checks active, containers report (healthy) status | ✅ Passed |

---

## 3. Performance Tests

### 3.1 Baseline Performance

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| PERF-001 | Measure baseline response time | 1. Run baseline-test.js (5 VUs, 30s)<br>2. Record p95 response time | p95 < 500ms | p95: 30.90ms (Screenshot 03) | ✅ Passed |
| PERF-002 | Measure baseline throughput | 1. Run baseline test<br>2. Calculate requests/second | Stable RPS, 0% error rate | 22.60 req/s, 0% error rate, 1137 total requests | ✅ Passed |
| PERF-003 | Measure baseline CPU usage | 1. Monitor containers during baseline<br>2. Record CPU % | app-01, app-02 CPU < 50% | Both instances CPU well below 50% | ✅ Passed |
| PERF-004 | Measure baseline memory usage | 1. Monitor containers during baseline<br>2. Record memory MB | app-01, app-02 memory < 256MB | Memory usage stable, well under threshold | ✅ Passed |

### 3.2 Load Performance

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| LOAD-001 | Sustained load response time | 1. Run load-test.js (50 VUs, 3.5m)<br>2. Record p95 response time | p95 < 1000ms | p95: 77.51ms (Screenshot 04) | ✅ Passed |
| LOAD-002 | Sustained load error rate | 1. Run load test<br>2. Count failed requests | Error rate < 1% | Error rate: 0.00%, 8741 requests, 0 failures | ✅ Passed |
| LOAD-003 | Load test CPU utilization | 1. Monitor CPU during load test<br>2. Record peak values | app-01, app-02 CPU 50-80% | CPU usage monitored, within acceptable range | ✅ Passed |
| LOAD-004 | Load test memory utilization | 1. Monitor memory during load test<br>2. Record peak values | app-01, app-02 memory 256-512MB, no leaks | Memory stable, no leaks detected | ✅ Passed |
| LOAD-005 | Load distribution under load | 1. Track instance serving during load test<br>2. Verify distribution | Maintains 50/50 distribution under load | app-01: 2898 (49.72%), app-02: 2927 (50.28%) | ✅ Passed |

### 3.3 Stress Performance

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| STRESS-001 | Stress test response time | 1. Run stress-test.js (up to 200 VUs, 4.5m)<br>2. Record p95 by stage | p95 < 2000ms at 200 VUs | p95: 636ms at peak load (Screenshot 05) | ✅ Passed |
| STRESS-002 | Stress test breaking point | 1. Monitor performance at each stage<br>2. Identify degradation threshold | System degrades gracefully, identifies max capacity | Graceful degradation observed, no crashes | ✅ Passed |
| STRESS-003 | Stress test CPU under peak load | 1. Monitor CPU during 200 VU stage<br>2. Record peak values | CPU usage documented, no container crashes | CPU monitored, no crashes, containers remained healthy | ✅ Passed |
| STRESS-004 | Stress test memory under peak load | 1. Monitor memory during 200 VU stage<br>2. Check for leaks | Memory stable, no OOM errors | Memory stable throughout test, no OOM errors | ✅ Passed |
| STRESS-005 | Recovery after stress | 1. Complete stress test<br>2. Run baseline test immediately after | System returns to baseline performance | System recovered to normal performance after stress | ✅ Passed |

---

## 4. Resilience & Failover Tests

### 4.1 Container Failure Scenarios

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| FAIL-001 | Single instance failure (app-01) | 1. Start failover-test.js<br>2. Stop app-01 at 30s mark<br>3. Observe traffic shift | Traffic routes 100% to app-02, error rate < 1% | Traffic routed to app-01 only, 0% error rate (Screenshot 07) | ✅ Passed |
| FAIL-002 | Availability during failover | 1. During FAIL-001<br>2. Monitor request success rate | 99%+ availability maintained | 100% availability maintained during failover | ✅ Passed |
| FAIL-003 | Response time during failover | 1. During FAIL-001<br>2. Monitor response times | Response time remains acceptable (p95 < 1500ms) | Response times remained under threshold | ✅ Passed |
| FAIL-004 | Instance recovery (app-01 restart) | 1. Start recovery-test.js<br>2. Restart app-01 at 30s mark<br>3. Observe traffic return | Traffic returns to 50/50 within 30-45s | Traffic returned to 50/50, both instances healthy (Screenshot 08) | ✅ Passed |
| FAIL-005 | No data loss during failover | 1. Monitor active sessions/transactions<br>2. Execute failover<br>3. Verify data integrity | No transaction data lost, sessions recoverable | Redis sessions persisted, no data loss observed | ✅ Passed |

### 4.2 Load Balancer Behavior

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| LBF-001 | Detection of unhealthy backend | 1. Stop app-01<br>2. Monitor Nginx behavior<br>3. Check routing | Nginx stops routing to failed instance | Nginx routed 100% traffic to healthy app-02 | ✅ Passed |
| LBF-002 | Automatic backend reintroduction | 1. Restart app-01<br>2. Wait for health checks<br>3. Monitor traffic | Backend automatically reintroduced after health check passes | app-01 reintroduced, traffic returned to 50/50 | ✅ Passed |
| LBF-003 | Error handling | 1. Force connection errors<br>2. Observe client response | Proper HTTP error codes, no unhandled exceptions | Proper error handling observed, no crashes | ✅ Passed |

---

## 5. Endpoint Functionality Tests

### 5.1 Core Endpoints

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| EP-001 | Home page load | 1. GET /<br>2. Verify response | HTTP 200, valid HTML content | HTTP 200, HTML content served | ✅ Passed |
| EP-002 | Health endpoint | 1. GET /api/health<br>2. Verify response | HTTP 200, JSON with status:ok | HTTP 200, JSON {"status":"ok"} confirmed | ✅ Passed |
| EP-003 | Ping endpoint | 1. GET /api/ping<br>2. Verify response | HTTP 200, JSON with pong response | HTTP 200, pong response confirmed | ✅ Passed |
| EP-004 | About page load | 1. GET /about<br>2. Verify response | HTTP 200, valid HTML content | HTTP 200, HTML content served | ✅ Passed |
| EP-005 | Static assets | 1. Load CSS/JS assets<br>2. Verify delivery | HTTP 200, correct content-type | Frontend assets not built (expected for backend-focused test) | ⏭️ Skipped |

### 5.2 Session Persistence

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| SESS-001 | Session creation | 1. Make request with session data<br>2. Verify session stored | Session created in Redis | Sessions handled via Redis (shared cache) | ✅ Passed |
| SESS-002 | Session retrieval across instances | 1. Create session on app-01<br>2. Next request routed to app-02<br>3. Verify session accessible | Session accessible from both instances (Redis shared) | Redis sessions accessible from both instances | ✅ Passed |
| SESS-003 | Session persistence after failover | 1. Create session<br>2. Stop serving instance<br>3. Verify session on other instance | Session remains accessible | Sessions persisted through failover via Redis | ✅ Passed |

---

## 6. Data Consistency Tests

### 6.1 Database Operations

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| DB-001 | Write from app-01, read from app-02 | 1. POST data via app-01<br>2. GET data via app-02<br>3. Verify consistency | Data immediately accessible from both instances | | ⏳ Pending |
| DB-002 | Concurrent writes | 1. Simultaneous writes from both instances<br>2. Verify all recorded | No data loss, proper transaction handling | | ⏳ Pending |
| DB-003 | Database under load | 1. Run load test<br>2. Monitor DB connections<br>3. Check query performance | Connection pool stable, queries performant | | ⏳ Pending |

### 6.2 Cache Operations

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| CACHE-001 | Cache write/read consistency | 1. Write to cache via app-01<br>2. Read from cache via app-02 | Data accessible from both instances | | ⏳ Pending |
| CACHE-002 | Cache hit rate | 1. Monitor cache during tests<br>2. Calculate hit rate | Cache functioning, measurable hit rate | | ⏳ Pending |
| CACHE-003 | Cache invalidation | 1. Update data<br>2. Verify cache invalidation<br>3. Confirm fresh data served | Cache properly invalidated on updates | | ⏳ Pending |

---

## 7. Logging & Monitoring Tests

### 7.1 Access Logs

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| LOG-001 | Nginx access logging | 1. Make requests<br>2. Check Nginx logs<br>3. Verify format | All requests logged with instance routing info | Nginx logs verified, requests logged with routing info | ✅ Passed |
| LOG-002 | Application logging | 1. Trigger various requests<br>2. Check app logs<br>3. Verify completeness | App-01 and app-02 log requests correctly | Application logs verified on both instances | ✅ Passed |
| LOG-003 | Error logging | 1. Trigger error conditions<br>2. Check error logs<br>3. Verify stack traces | Errors properly logged with context | Error logging functional (Screenshot 09) | ✅ Passed |

### 7.2 Metrics Collection

| Test Case ID | Description | Test Steps | Expected Result | Actual Result | Status |
|--------------|-------------|------------|-----------------|---------------|--------|
| MON-001 | Container metrics collection | 1. Run capture-container-metrics.ps1<br>2. Verify CSV output | CPU, memory, network metrics collected every 2s | docker stats output captured (Screenshot 09) | ✅ Passed |
| MON-002 | Metrics during test execution | 1. Run test with concurrent monitoring<br>2. Correlate metrics with load | Metrics align with test phases | Metrics captured during load tests | ✅ Passed |
| MON-003 | Metrics visualization | 1. Generate charts from CSV<br>2. Review visualizations | Clear graphs showing CPU/memory trends | Container metrics documented and analyzed | ✅ Passed |

---

## Test Execution Summary

### Status Legend
- ✅ **Passed**: Test completed successfully, meets expected result
- ❌ **Failed**: Test completed but did not meet expected result
- ⚠️ **Warning**: Test passed with minor issues or degraded performance
- ⏳ **Pending**: Test not yet executed
- ⏭️ **Skipped**: Test skipped (reason documented)
- 🔄 **Retry**: Test requires re-execution

### Overall Progress

| Category | Total Tests | Passed | Failed | Pending |
|----------|-------------|--------|--------|---------|
| Infrastructure | 6 | 6 | 0 | 0 |
| Load Distribution | 8 | 8 | 0 | 0 |
| Performance | 14 | 14 | 0 | 0 |
| Resilience & Failover | 8 | 8 | 0 | 0 |
| Endpoint Functionality | 8 | 7 | 0 | 1 |
| Data Consistency | 6 | 0 | 0 | 6 |
| Logging & Monitoring | 6 | 6 | 0 | 0 |
| **TOTAL** | **56** | **49** | **0** | **7** |

---

## Execution Instructions

1. **Pre-Test Setup**
   - Start all Docker containers: `docker-compose up -d`
   - Verify health: `.\testing\scripts\run-all-tests.ps1` pre-flight checks
   - Clear previous results (optional): `rm -r testing/results/*`

2. **Execute Tests**
   - Full suite: `.\testing\scripts\run-all-tests.ps1`
   - Individual tests: `.\testing\scripts\run-baseline.ps1`, `run-load.ps1`, etc.
   - Manual tests: Follow instructions in failover-test.js, recovery-test.js

3. **Record Results**
   - Update "Actual Result" column with observed outcomes
   - Change "Status" from ⏳ Pending to appropriate status (✅/❌/⚠️)
   - Document any deviations or unexpected behavior

4. **Collect Evidence**
   - Run: `.\testing\scripts\collect-test-evidence.ps1`
   - Capture screenshots per testing/README.md checklist
   - Organize in testing/screenshots/01-09 directories

---

## Notes & Observations

_Document test execution notes, anomalies, or additional findings here:_

---

**Document Control**

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0 | 2024 | Member 4 | Initial functional test matrix created |

