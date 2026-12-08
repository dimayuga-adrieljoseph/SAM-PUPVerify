# High Availability Failover Test Results

**Date:** December 8, 2026  
**Environment:** Local Docker Compose HA Stack (`pupverify-nginx` + `pupverify-app-01` + `pupverify-app-02` + `pupverify-mysql` + `pupverify-redis`)  
**Test Duration:** ~25 seconds  
**Executed By:** Member 4 — Rollan D. Dazo (Performance, Failover & Load Testing Engineer)  
**Reviewed By:** Member 1 — John Mark E. Managbanag (Application Deployment Engineer & Backend Developer) & Member 2 — Adriel Joseph I. Dimayuga (Load Balancer & Frontend Engineer)

---

## Test Objective

Verify that the PUPVerify High Availability system can:
1. Evenly distribute incoming `/api/*` requests across both stateless Apache/Laravel instances
2. Automatically detect an instance outage via Nginx passive failover (`max_fails=3`, `fail_timeout=10s`, `proxy_next_upstream`)
3. Route 100% of traffic to the healthy sibling instance with zero failed client requests
4. Automatically re-admit the recovered instance after restart and restore balanced traffic distribution

---

## Test Procedure

### Phase 1: Normal Operation Verification
- Sent 20 sequential requests to `/api/health` (and 10 sequential requests to `/api/ping` inspecting `X-Served-By`)
- Verified balanced distribution across `pupverify-app-01` and `pupverify-app-02`

### Phase 2: Failure Simulation
- Stopped `app-01` container: `docker compose stop app-01`
- Sent 10 consecutive requests through Nginx (`http://localhost/api/health` and `/api/results/check`) to verify failover behavior

### Phase 3: Recovery Simulation
- Restarted `app-01` container: `docker compose start app-01`
- Waited 15 seconds for Docker health check (`/api/ping`) and Nginx `fail_timeout=10s` window to elapse
- Sent 10 consecutive requests to verify automatic pool re-entry

---

## Test Results

### Phase 1: Normal Operation (Before Failure)
- `pupverify-app-01`: 10 requests (50%)
- `pupverify-app-02`: 10 requests (50%)
- **Result:** PASS — Balanced 50/50 distribution confirmed

### Phase 2: Failure Simulation (`app-01` Stopped)
- `pupverify-app-01`: 0 requests (0%) — Instance DOWN
- `pupverify-app-02`: 10 requests (100%) — Handling all traffic (HTTP 200)
- **Observed Failover Time:** < 1 second (`proxy_next_upstream` seamlessly retried on `app-02`)
- **Failed Client Requests:** 0
- **Result:** PASS — Automatic zero-downtime failover confirmed

### Phase 3: Recovery Simulation (`app-01` Restarted)
- `pupverify-app-01`: 5 requests (50%) — Automatically re-admitted
- `pupverify-app-02`: 5 requests (50%) — Continuing service
- **Observed Recovery Time:** ~15 seconds (container boot + `fail_timeout=10s`)
- **Result:** PASS — Self-healing recovery confirmed

---

## High Availability Metrics Summary

| Metric | Target | Actual | Status |
|---|---|---|---|
| System Uptime During Node Failure | 100% | 100% | PASS |
| Failed Client Requests | 0% | 0% | PASS |
| Failover Time | < 5 sec | < 1 sec | PASS |
| Recovery Time | < 30 sec | ~15 sec | PASS |
| Load Distribution (Normal) | 50/50 | 50/50 | PASS |
| Load Distribution (Failure) | 0/100 | 0/100 | PASS |
| Load Distribution (Recovery) | 50/50 | 50/50 | PASS |

---

## Verified Infrastructure Configuration

### Services Tested
- **Load Balancer:** `pupverify-nginx` (`nginx:1.27-alpine`)
- **Application Instances:**
  - `pupverify-app-01` (`php:8.5-apache` + Laravel 13, internal port `8081`)
  - `pupverify-app-02` (`php:8.5-apache` + Laravel 13, internal port `8082`)
- **Database:** `pupverify-mysql` (`mysql:8.4`, internal port `3306`, host-isolated `127.0.0.1:3307`)
- **Cache / Sessions:** `pupverify-redis` (`redis:7-alpine`, internal port `6379`, host-isolated `127.0.0.1:6380`)

### Actual Nginx Upstream Configuration (`infrastructure/nginx/conf.d/upstream.conf`)
```nginx
upstream pupverify_backend {
    least_conn;

    server app-01:8081
        max_fails=3
        fail_timeout=10s;

    server app-02:8082
        max_fails=3
        fail_timeout=10s;

    keepalive 32;
}
```

### Proxy Failover Directives (`infrastructure/nginx/conf.d/default.conf`)
```nginx
proxy_next_upstream         error timeout http_500 http_502 http_503 http_504;
proxy_next_upstream_tries   2;
proxy_next_upstream_timeout 20s;
```

---

## Sign-Off

- **Tested By:** Rollan D. Dazo (Member 4 — Performance, Failover & Load Testing Engineer)
- **Reviewed By:** John Mark E. Managbanag (Member 1 — Application Deployment Engineer & Backend Developer)
- **Reviewed By:** Adriel Joseph I. Dimayuga (Member 2 — Load Balancer & Frontend Engineer)
- **Date:** December 8, 2026
- **Status:** ALL FAILOVER & RECOVERY TESTS PASSED
