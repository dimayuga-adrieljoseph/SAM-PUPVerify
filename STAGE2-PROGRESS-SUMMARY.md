# Stage 2 Progress Summary — Group 10 (Team Undrafted)

**Last Updated:** December 8, 2026  
**Environments Verified:** Local Docker Compose HA Stack & Live Railway Cloud Deployment  
**Overall Stage 2 Status:** Complete & Documented

---

## Team Role & Progress Overview

| Member | Assigned Role | Key Deliverables Completed | Status |
|---|---|---|---|
| **Member 1 — Managbanag, John Mark E.** | Application Deployment Engineer & Backend Developer | Complete Laravel 13 HA API (48 routes), Vue 3 live API integration, PHP 8.5 / Apache 2.4 optimization (`php-prod.ini`, `mpm_prefork.conf`), OWASP security hardening, 38 PHPUnit tests (405 assertions), Docker HA stack, and live Railway dual-instance deployment (`app-01`, `app-02`, shared `MySQL`) | Complete (100%) |
| **Member 2 — Dimayuga, Adriel Joseph I.** | Load Balancer & Frontend Engineer | Vue 3 + Vite SPA foundation, API contract, Nginx reverse proxy & `least_conn` load balancer (`upstream.conf`, `default.conf`, `/nginx-health`, passive failover), `documentation/nginx-load-balancer.md`, and k6 load test scripts | Complete (100%) |
| **Member 3 — Manicio, Dion Kylo C.** | Infrastructure & Database Engineer | Initial Laravel 13 project bootstrap, core PUPVerify database schema migrations, initial PHP 8.5 Apache Dockerization (`infrastructure/Dockerfile`), and Railway pre-deploy preparation | Complete (100%) |
| **Member 4 — Dazo, Rollan D.** | Performance, Failover & Load Testing Engineer | Local Docker HA failover simulation (`FAILOVER-TEST-RESULTS.md`), k6 v2.4.0 Basic load test (1,558 reqs) and 200-VU Stress test (102,782 reqs) (`LOAD-TEST-RESULTS.md`) | Complete (100%) |

---

## Live Deployment & Verification Summary

### 1. Live Railway Cloud Deployment (Completed by Member 1)
- **Instance 1 (`app-01`):** `https://sam-pupverify-production.up.railway.app` (`APP_INSTANCE_ID=pupverify-app-01`)
  - `/api/ping`: HTTP 200 OK
  - `/api/health`: HTTP 200 OK (`mysql: ok`, ~13.15–13.71 ms latency)
  - `/api/results/check` (`PUP-2025-00001`): `Juan Santos Dela Cruz | PASSED | BSCS | Score: 82.5`
- **Instance 2 (`app-02`):** `https://app-02-production-2cbedb47.up.railway.app` (`APP_INSTANCE_ID=pupverify-app-02`)
  - `/api/ping`: HTTP 200 OK
  - `/api/health`: HTTP 200 OK (`mysql: ok`, ~37.12 ms warm latency)
  - `/api/results/check` (`PUP-2025-00001`): `Juan Santos Dela Cruz | PASSED | BSCS | Score: 82.5`
- **Shared Database:** Managed Railway `MySQL` (`mysql.railway.internal:3306`, persistent `mysql-volume`)
- **Stateless Auth Verified:** Sanctum Bearer token issued on `app-01` validated seamlessly on `app-02` with active `HSTS` and `CSP` headers.

### 2. Local Docker Compose HA Stack
- All 5 core containers running and healthy: `pupverify-nginx`, `pupverify-app-01`, `pupverify-app-02`, `pupverify-mysql` (`127.0.0.1:3307`), `pupverify-redis` (`127.0.0.1:6380`).
- Nginx `least_conn` upstream pool (`pupverify_backend`) verified with `max_fails=3`, `fail_timeout=10s`, `keepalive 32`, and `proxy_next_upstream` failover.

### 3. Automated Testing, Security & Performance Benchmarks

| Metric | Target | Actual Verified Result | Status |
|---|---|---|---|
| PHPUnit Feature Test Suite | 100% Pass | 38/38 tests passed (405 assertions in 1,237 ms) | PASS |
| Dependency Security (`composer audit`) | 0 CVEs | 0 known vulnerabilities | PASS |
| MySQL Result Lookup Query Plan (`EXPLAIN`) | Indexed lookup | `type: const`, `rows: 1` (`applicants_examination_number_unique`) | PASS |
| Load Balancing Distribution (20 VUs) | 50/50 ± 5% | 50.0% / 50.0% (1,558 requests) | PASS |
| Load Balancing Distribution (200 VUs) | 50/50 ± 5% | 50.2% / 49.8% (102,782 requests) | PASS |
| Failover Downtime (`app-01` stopped) | 0 requests lost | 0 failed requests (< 1s failover, ~15s recovery) | PASS |
| Basic Load `p(95)` Latency (20 VUs) | < 500 ms | 57.89 ms (0% errors) | PASS |
| Stress Test `p(95)` Latency (200 VUs) | < 2,000 ms | 1,570 ms (~190 req/s, 0% errors) | PASS |
| Live Railway Dual-Instance Deployment | Active & Healthy | `app-01` + `app-02` + shared `MySQL` live & verified | PASS |

---

## Documentation Artifacts

| Document | Description | Status |
|---|---|---|
| `BACKEND-CODE-STATUS.md` | Backend, optimization, security, and live Railway audit | Updated & Verified |
| `FAILOVER-TEST-RESULTS.md` | Docker HA failover & self-healing recovery results | Updated & Verified |
| `LOAD-TEST-RESULTS.md` | k6 v2.4.0 Basic (20 VUs) & Stress (200 VUs) benchmark results | Updated & Verified |
| `STAGE2-PROGRESS-SUMMARY.md` | Consolidated Stage 2 team progress & live metrics | Updated & Verified |
| `documentation/nginx-load-balancer.md` | Nginx Option A architecture & proxy deployment guide | Complete |
| `documentation/api-contract.md` | Complete REST API specification | Complete |
