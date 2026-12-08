# PUPVerify Load Testing Results

**Test Environment:** Local Docker Compose HA Stack (`http://localhost` → Nginx `least_conn` → `app-01:8081` + `app-02:8082`)  
**Date:** December 8, 2026  
**Executed By:** Member 4 — Rollan D. Dazo (Performance, Failover & Load Testing Engineer)  
**Tool:** k6 v2.4.0 (`windows/amd64`)

---

## Test 1: Basic Load Test — PASSED

**Objective:** Verify Nginx evenly distributes requests across both backend instances under steady moderate load while keeping latency well below threshold.

**Configuration (`tests/load/basic-load-test.js`):**
- Ramp up: 30s to 20 VUs
- Sustain: 60s at 20 VUs
- Ramp down: 15s to 0 VUs
- Total duration: ~1m 46s

### Load Distribution
```text
Requests reaching pupverify-app-01:   779 (50.0%)
Requests reaching pupverify-app-02:   779 (50.0%)
Total requests:                     1,558
```

### Performance Metrics & Thresholds
| Metric | Result | Threshold | Status |
|---|---|---|---|
| Total Completed Iterations | 1,558 | — | PASS |
| HTTP Failure Rate (`http_req_failed`) | 0.00% (0 errors) | < 1% | PASS |
| Average Response Time | 23.52 ms | — | PASS |
| Median (`p50`) | 15.89 ms | — | PASS |
| `p90` Response Time | 40.67 ms | — | PASS |
| `p95` Response Time | **57.89 ms** | < 500 ms | PASS |
| Max Response Time | 824.98 ms | — | PASS |

### Functional Checks (100% Passed)
- Nginx health (`/nginx-health` HTTP 200 & JSON `ok`): `1,558 / 1,558`
- API ping (`/api/ping` HTTP 200 & `server` key): `1,558 / 1,558`
- Frontend root (`/` HTTP 200 & HTML): `1,558 / 1,558`

---

## Test 2: Peak Stress Test (200 VUs) — PASSED

**Objective:** Push concurrent traffic to 10x normal baseline to verify stability, error rate, and load distribution under peak PUPCET release-day load.

**Configuration (`tests/load/stress-test.js`):**
- Warm-up: 1m to 20 VUs → 2m to 50 VUs → 2m to 100 VUs
- Peak stress: 3m sustained at **200 VUs**
- Cool-down: 1m to 0 VUs
- Total duration: 9m 0.1s

### Load Distribution
```text
Requests reaching pupverify-app-01:  51,573 (50.2%)
Requests reaching pupverify-app-02:  51,209 (49.8%)
Total requests:                     102,782
```

### Performance Metrics & Thresholds
| Metric | Result | Threshold | Status |
|---|---|---|---|
| Total Completed Requests | **102,782** | — | PASS |
| HTTP Failure Rate (`http_req_failed`) | **0.00%** (0 errors) | < 5% | PASS |
| Sustained Throughput | **~190 req/s** | — | PASS |
| Average Response Time | 413 ms | — | PASS |
| Median (`p50`) | 207 ms | — | PASS |
| `p90` Response Time | 1,012 ms | — | PASS |
| `p95` Response Time | **1,570 ms** | < 2,000 ms | PASS |
| Peak Concurrent Users | 200 VUs | — | PASS |

---

## Test 3: Availability / Failover Test

- **Manual Failover Verification:** **PASSED** — Zero failed requests during forced `docker compose stop app-01` and automatic recovery after `docker compose start app-01` (see `FAILOVER-TEST-RESULTS.md`).
- **Automated k6 Availability Script (`tests/load/availability-test.js`):** Ready for optional continuous failover benchmark during live defense.

---

## Summary & Test Script Status

| Script | Scope | Status |
|---|---|---|
| `tests/load/basic-load-test.js` | 20 VUs, 1,558 requests, 50.0%/50.0% split, `p95 = 57.89 ms` | Executed — PASSED |
| `tests/load/stress-test.js` | 200 VUs, 102,782 requests, 50.2%/49.8% split, `p95 = 1,570 ms` | Executed — PASSED |
| `tests/load/availability-test.js` | Live automated failover verification (manual test already passed) | Optional / Ready |

### Key Conclusions
1. **Near-Exact Load Balancing at Scale:** Nginx `least_conn` maintained `50.0% / 50.0%` at 20 VUs and `50.2% / 49.8%` across `102,782` requests at 200 VUs.
2. **Zero Error Rate Under Peak Load:** `0` failed requests (`0` HTTP 5xx responses) across all `104,340` combined k6 requests.
3. **Production-Ready Headroom:** Sustained `~190 req/s` with `p95 = 1,570 ms` on dual local Apache containers, confirming strong capacity for PUP Taguig admission result surges.
