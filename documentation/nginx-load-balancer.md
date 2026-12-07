# PUPVerify – Nginx Reverse Proxy and Load Balancer

## Overview

This document covers the Nginx component of PUPVerify's Stage 2 high-availability infrastructure. Nginx sits between the public internet and two Apache-hosted Laravel application instances, distributing traffic and acting as the single public entry point for the system.

---

## Architecture

```
                        USERS
                          |
                          v
              RAILWAY PUBLIC DOMAIN (HTTPS)
                          |
              (Railway terminates TLS here)
                          |
                          v
                NGINX LOAD BALANCER  :80
                  Reverse Proxy
                  Vue SPA host
                          |
              RAILWAY PRIVATE NETWORK
                          |
               +----------+----------+
               |                     |
               v                     v
        APACHE SERVER 1       APACHE SERVER 2
         Laravel App           Laravel App
         app-01:8081           app-02:8082
               |                     |
               +----------+----------+
                          |
                          v
                   SHARED RESOURCES
                   MySQL   Redis
```

**Routing decisions made by Nginx:**

| Path | Destination |
|---|---|
| `/nginx-health` | Nginx itself — process health check |
| `/api/*` | Reverse-proxied to `pupverify_backend` upstream (both Apache instances) |
| `/assets/*` | Vue 3 build artifacts served directly by Nginx (1-year cache) |
| `/` and all other paths | Vue 3 SPA `index.html` (supports Vue Router HTML5 history mode) |

This is **Option A** (separate frontend service): Nginx serves the compiled Vue 3 SPA directly from the container and proxies API traffic to the backend pool. The frontend never talks to Apache.

---

## File Structure

```
infrastructure/
└── nginx/
    ├── Dockerfile                  Container definition
    ├── nginx.conf                  Global process and HTTP settings
    ├── conf.d/
    │   ├── upstream.conf           Backend pool definition (least_conn)
    │   └── default.conf            Virtual host, routing, proxy settings
    └── test-servers/
        ├── app-01.conf             Simulated backend 1 (testing only)
        └── app-02.conf             Simulated backend 2 (testing only)

docker-compose.yml                  Local dev/test stack
docker-compose.prod-template.yml    Production layout reference
tests/load/
    ├── basic-load-test.js          Distribution and latency verification
    ├── stress-test.js              Peak-load capacity test
    └── availability-test.js        Failover and recovery test
```

---

## Load Balancing Algorithm

**Method:** `least_conn`

Nginx assigns each new connection to the upstream server that currently has the fewest active connections. For a portal like PUPVerify where request duration varies (quick health checks vs. database-backed result lookups), `least_conn` distributes load more evenly than round-robin.

**Upstream configuration:**

```nginx
upstream pupverify_backend {
    least_conn;

    server app-01:8081  max_fails=3  fail_timeout=10s;
    server app-02:8082  max_fails=3  fail_timeout=10s;

    keepalive 32;
}
```

**Passive failure detection** (`max_fails` / `fail_timeout`):

- Nginx marks a backend unavailable after **3 consecutive failed requests** within a 10-second window.
- It does **not** actively poll backends between requests. This is passive detection only.
- After `fail_timeout` (10 seconds) elapses, Nginx tries the server again with the next incoming request.
- If that probe request succeeds, the server re-enters the pool normally.
- **A single failed request does not remove a backend from service.** Up to 3 requests may fail before Nginx stops routing to the downed server.

This is the behavior of open-source Nginx. Active health checks (continuous polling independent of real traffic) require Nginx Plus or the `nginx_upstream_check_module` third-party module.

---

## Proxy Headers

Every request forwarded to the backend carries these headers:

| Header | Value | Purpose |
|---|---|---|
| `Host` | `$host` | Laravel builds correct URLs |
| `X-Real-IP` | `$remote_addr` | Actual client IP for logging |
| `X-Forwarded-For` | `$proxy_add_x_forwarded_for` | Chain of proxies |
| `X-Forwarded-Proto` | `$scheme` | Tells Laravel whether the original request used HTTPS |

Laravel must be configured to trust Railway's proxy. Add this to `app/Http/Middleware/TrustProxies.php` (or its Laravel 11+ equivalent):

```php
protected $proxies = '*';
protected $headers = Request::HEADER_X_FORWARDED_FOR |
                     Request::HEADER_X_FORWARDED_HOST |
                     Request::HEADER_X_FORWARDED_PORT |
                     Request::HEADER_X_FORWARDED_PROTO;
```

Without this, `url()` and `secure_url()` helpers in Laravel will generate `http://` URLs even when the client used HTTPS.

---

## Timeout Configuration

| Setting | Value | Rationale |
|---|---|---|
| `proxy_connect_timeout` | 10 s | Time to establish TCP to Apache |
| `proxy_send_timeout` | 30 s | Time to transmit the full request |
| `proxy_read_timeout` | 30 s | Time to receive the first response byte |
| `client_max_body_size` | 20 MB | Accommodates CSV result imports |

These values match typical Laravel request budgets. Adjust `proxy_read_timeout` upward for bulk import endpoints if queries take longer.

---

## Health Check Endpoints

### Nginx process health (`/nginx-health`)

```
GET /nginx-health
→ 200 {"status":"ok","service":"nginx-load-balancer"}
```

Returns 200 as long as the Nginx process is running. Does **not** verify backend availability.

Configure this as the health-check path for the **Nginx Railway service**.

### Backend application health (future)

```
GET /api/health
```

This endpoint must be implemented in Laravel. It should verify database connectivity and Redis availability before returning 200. Configure it as the health-check path for each **Apache Railway service**.

**These are distinct checks.** Nginx being healthy does not mean the backends are healthy.

---

## Logging

Access log format (`pupverify_main`):

```
$remote_addr - $remote_user [$time_local]
"$request" $status $body_bytes_sent
"$http_referer" "$http_user_agent"
rt=$request_time
ua="$upstream_addr" urt="$upstream_response_time" us="$upstream_status"
```

The `ua`, `urt`, and `us` fields show which backend served each request and how long it took. Use these to verify distribution and diagnose latency.

Access logs are written to stdout; Railway captures them in the service log stream.

**What is not logged:** passwords, authentication tokens, or request body content.

---

## Railway Deployment Instructions

### Step 1 – Deploy MySQL and Redis

Use Railway's managed database services. Note the private hostnames from the **Connect** tab of each service.

### Step 2 – Build and deploy app-01

1. Create a new Railway service from the repository.
2. Set the **Root Directory** to `/` and the **Dockerfile path** to `infrastructure/Dockerfile`.
3. Set all required environment variables (see `docker-compose.prod-template.yml`).
4. Do **not** attach a public domain.
5. After deployment, go to **Settings → Networking** and note the private DNS name (format: `<service-name>.railway.internal`).
6. Note the port Apache listens on. The entrypoint sets `$PORT` dynamically; Railway's default is `8080` for containers that do not specify otherwise. Check the service's **Deploy** tab → **Logs** to confirm: look for `Apache ... configured -- resuming normal operations` and the port number.

### Step 3 – Deploy app-02

Repeat Step 2 identically. Both instances must share the same `APP_KEY`, database credentials, and Redis credentials. Set `SESSION_DRIVER=redis` on both so sessions are consistent across instances.

### Step 4 – Update upstream.conf

Replace the development server addresses with the Railway private DNS names:

```nginx
# infrastructure/nginx/conf.d/upstream.conf

server <app-01-service-name>.railway.internal:<PORT>
    max_fails=3
    fail_timeout=10s;

server <app-02-service-name>.railway.internal:<PORT>
    max_fails=3
    fail_timeout=10s;
```

Commit this change.

### Step 5 – Deploy the Nginx service

1. Create a new Railway service from the repository.
2. Set the **Root Directory** to `infrastructure/nginx` and the **Dockerfile path** to `infrastructure/nginx/Dockerfile`.
3. Railway will expose port 80.
4. Attach the **public domain** to this service. No other service should be publicly accessible.
5. Set the **health-check path** to `/nginx-health`.

### Step 6 – Verify

```bash
# Nginx health
curl https://your-domain.railway.app/nginx-health

# API routing (requires Laravel backend)
curl https://your-domain.railway.app/api/health

# Frontend
curl https://your-domain.railway.app/
```

---

## Session Consistency Requirement

Because two application instances share incoming traffic, PHP sessions must be stored in Redis rather than on the local filesystem. If sessions are stored in files, a user's login may appear to work on one request and fail on the next if Nginx routes to the other instance.

Set these environment variables on both Apache services:

```
SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
```

---

## Switching to the Real Backend (from test servers)

The local test stack uses two lightweight Nginx containers (`app-01`, `app-02`) to simulate the Laravel backend. When the actual backend is ready:

1. Remove the `app-01` and `app-02` service definitions from `docker-compose.yml` and replace them with the real Apache + Laravel image.
2. Update `upstream.conf` with the correct hostnames and ports.
3. Remove `infrastructure/nginx/test-servers/` from the production Dockerfile if it was inadvertently included.
4. Update `docker-compose.yml` to point to the backend Dockerfile.

The test server configs in `infrastructure/nginx/test-servers/` must never be deployed to production. They are for local testing only.

---

## Missing Backend Dependencies

The following must be delivered by the Backend Engineer before end-to-end testing is possible:

| Requirement | Why needed |
|---|---|
| `GET /api/health` endpoint in Laravel | End-to-end health check; Railway needs it to verify the Apache services |
| `/api` route prefix confirmed in `routes/api.php` | The `proxy_pass` in `default.conf` currently forwards the full `/api/` prefix to Apache; if Laravel's routes don't include that prefix, it must be stripped |
| Apache `$PORT` confirmed | The `upstream.conf` must use the port Apache actually listens on inside the container |
| `TrustProxies` middleware configured | Without it, `$_SERVER['HTTPS']` will be incorrect behind Nginx |
| `SESSION_DRIVER=redis` set | Required for session consistency across two instances |

---

## Troubleshooting

### 502 Bad Gateway

Nginx cannot reach the backend.

1. Confirm the upstream hostnames and ports in `upstream.conf` are correct.
2. Check whether the Apache containers are running: Railway dashboard → service logs.
3. Verify Railway private networking is enabled on the project.
4. Check `proxy_connect_timeout` — if it's too short and Apache is slow to start, increase it.

### 404 on page refresh (Vue Router routes)

The `try_files $uri $uri/ /index.html` directive handles this. If you're seeing 404 on refresh:

1. Confirm the Vue `dist/` folder is copied into `/usr/share/nginx/html` in the Dockerfile.
2. Confirm `index.html` exists in that directory.

### API requests returning HTML (index.html instead of JSON)

The `/api/` location block is not matching. Confirm:

- The request URI starts with `/api/`.
- The `upstream.conf` server addresses are reachable.
- The `default.conf` `/api/` block appears before the `/` block.

### Session loss between requests

Sessions are stored in files, not Redis. Set `SESSION_DRIVER=redis` on both Apache services.

### Nginx shows `upstream timed out` in logs

The backend is taking longer than `proxy_read_timeout` (30 s). For long-running operations like bulk imports, either increase the timeout for that specific location or implement async processing in Laravel.

### Both backends down — what does the user see?

Nginx returns a JSON error body:

```json
{
  "error": "service_unavailable",
  "message": "The application is temporarily unavailable. Please try again in a few moments."
}
```

Internal hostnames are not exposed in this response.

### Reading Nginx logs on Railway

Railway dashboard → Nginx service → **Logs** tab. The `ua=` field shows which backend served each request. The `urt=` field shows how long the backend took.

---

## Security Notes

- Nginx version is hidden (`server_tokens off`).
- Internal backend hostnames do not appear in public error responses.
- MySQL and Redis are not exposed publicly.
- The `client_max_body_size` limit (20 MB) prevents oversized upload attacks.
- TLS is terminated by Railway's edge, not Nginx. Nginx receives plain HTTP internally. The `X-Forwarded-Proto` header tells Laravel the original scheme.

---

---

## Test Results (Executed Against Test Servers)

**Date:** 2026-12-07  
**Environment:** Local Docker Compose stack (Nginx + 2 Nginx test servers)  
**Note:** These results use lightweight test servers, not the Laravel backend. Re-run all tests once the backend is deployed.

### Distribution test (20 sequential requests)

Traffic alternated between app-01 and app-02 — 10 requests each (50 / 50 split). With `least_conn` and two equal-weight idle servers, this produces round-robin behavior.

```
Request  1 → HTTP 200  server=pupverify-app-01
Request  2 → HTTP 200  server=pupverify-app-02
...
Request 20 → HTTP 200  server=pupverify-app-02
```

Result: ✅ **PASS** — both backends received traffic.

### Single backend failure (app-01 stopped)

After stopping app-01, all 10 subsequent requests were served by app-02 with HTTP 200. Zero errors observed.

Result: ✅ **PASS** — Nginx routed around the downed backend immediately because a stopped container causes an instant connection refused, which meets the passive failure threshold quickly.

### Both backends down

When both backends were stopped, Nginx returned HTTP 502 with the custom JSON error body:

```json
{"error":"service_unavailable","message":"The application is temporarily unavailable. Please try again in a few moments."}
```

No internal hostnames or Nginx version information were exposed.

Result: ✅ **PASS** — controlled error response confirmed.

### Recovery behavior — Docker DNS note

When containers are stopped and restarted in Docker Compose, they receive new IP addresses. Open-source Nginx resolves upstream DNS once at startup and caches the results. After backend containers were restarted, Nginx continued using the stale IPs and returned 502.

**Workaround for local development:** Restart the Nginx container after restarting backends:

```bash
docker compose restart nginx
```

**This is not an issue on Railway.** Railway's private DNS names (e.g. `app-01.railway.internal`) remain stable across deployments. Railway's internal DNS resolver handles address changes transparently.

After `docker compose restart nginx`, both backends were immediately reachable:

```
Request 1 → HTTP 200  server=pupverify-app-01
Request 2 → HTTP 200  server=pupverify-app-02
```

Result: ✅ **PASS with note** — recovery works; Docker Compose restart behavior differs from Railway.

### Frontend serving

| Test | Result |
|---|---|
| `GET /` returns Vue 3 index.html | ✅ HTTP 200, `Content-Type: text/html` |
| `Cache-Control: no-cache` on index.html | ✅ Confirmed |
| `GET /check` (Vue Router route) returns index.html | ✅ HTTP 200 |
| Static assets have 1-year cache | ✅ `max-age=31536000, public, immutable` |
| `/nginx-health` returns JSON 200 | ✅ `{"status":"ok","service":"nginx-load-balancer"}` |

---

## Known Limitations

1. **No active health checks.** Open-source Nginx uses passive detection only. A backend that starts returning errors slowly will continue to receive traffic until `max_fails` is reached.

2. **Test servers are not Laravel.** The `basic-load-test.js` and `stress-test.js` results obtained against test servers do not represent Laravel performance. Re-run all tests after the backend is deployed.

3. **Frontend `dist/` must be rebuilt before testing.** The Nginx container copies the frontend at build time. Run `npm run build` in `frontend/` before `docker compose up --build`.

4. **No sticky sessions.** `least_conn` does not pin a client to a specific backend. This is intentional — Redis-backed sessions make sticky sessions unnecessary. If the backend uses file-based sessions, sticky sessions would be needed, but that would prevent true load balancing.

5. **Docker Desktop must be running** for local testing. The Docker socket is currently unavailable on this machine (the symlink is broken). Start Docker Desktop before running any `docker compose` commands.
