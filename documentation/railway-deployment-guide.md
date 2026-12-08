# PUPVerify – Railway Deployment Guide

## Current Status (from project dashboard)

| Service | Status | Notes |
|---|---|---|
| MySQL | ✅ Online | Managed Railway database |
| app-01 | 💤 Sleeping | Needs env vars set, then redeploy |
| app-02 | 💤 Sleeping | Needs env vars set, then redeploy |
| Redis | ❌ Missing | Must be added |
| Nginx | ❌ Missing | Must be added |

Complete the steps below in order. Each step depends on the previous one.

---

## Step 1 – Add Redis

Redis is required before the Laravel backend can serve any request (sessions, cache, rate limiting, and queue all use Redis).

1. In the Railway dashboard, open your **PUPVerify** project → **production** environment.
2. Click **+ Add** → **Database** → **Add Redis**.
3. Railway provisions a managed Redis instance. Wait for it to show **Online**.
4. Click the **Redis** service → **Connect** tab.
5. Note the **Private URL** — it looks like:

   ```
   redis://default:<password>@redis.railway.internal:6379
   ```

   Write down three values:
   - `REDIS_HOST` = the hostname part (e.g. `redis.railway.internal`)
   - `REDIS_PASSWORD` = the password part
   - `REDIS_PORT` = `6379`

---

## Step 2 – Get the MySQL connection details

You already have MySQL running. Get its private connection details.

1. Click the **MySQL** service → **Connect** tab.
2. Note the **Private** values:
   - `MYSQLHOST` → this is your `DB_HOST`
   - `MYSQLPORT` → this is your `DB_PORT` (typically `3306`)
   - `MYSQLDATABASE` → this is your `DB_DATABASE`
   - `MYSQLUSER` → this is your `DB_USERNAME`
   - `MYSQLPASSWORD` → this is your `DB_PASSWORD`

Railway's MySQL service also exposes these as shared variables you can reference with `${{MySQL.MYSQLHOST}}` syntax in other services.

---

## Step 3 – Configure app-01 environment variables

1. Click the **app-01** service → **Variables** tab.
2. Click **Raw Editor** and paste the following, substituting the real values from Steps 1–2:

```env
APP_NAME=PUPVerify
APP_ENV=production
APP_DEBUG=false
APP_KEY=                        ← generate with: php artisan key:generate --show
APP_URL=                        ← set AFTER Nginx gets its domain (e.g. https://pupverify.up.railway.app)
APP_VERSION=1.0.0
APP_INSTANCE_ID=pupverify-app-01

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
DB_TIMEOUT=5
DB_PERSISTENT=false

SESSION_DRIVER=redis
SESSION_CONNECTION=session
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_DOMAIN=

CACHE_STORE=redis
CACHE_PREFIX=pupverify_cache_
QUEUE_CONNECTION=redis

REDIS_CLIENT=predis
REDIS_HOST=${{Redis.REDISHOST}}
REDIS_PASSWORD=${{Redis.REDISPASSWORD}}
REDIS_PORT=${{Redis.REDISPORT}}
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_SESSION_DB=2

FILESYSTEM_DISK=local
UPLOADS_DISK=local

SANCTUM_EXPIRATION=480
TRUSTED_PROXIES=*
CORS_ALLOWED_ORIGINS=              ← set AFTER Nginx gets its domain (see Step 7)

RATE_LIMIT_RESULTS_CHECK_IP=15
RATE_LIMIT_RESULTS_CHECK_EXAM=5
RATE_LIMIT_AUTH_LOGIN_EMAIL=5
RATE_LIMIT_AUTH_LOGIN_IP=20
RATE_LIMIT_PUBLIC_API=60
RATE_LIMIT_ADMIN_API=120
RATE_LIMIT_ADMIN_IMPORT=10

CACHE_RESULT_TTL=300
CACHE_ANNOUNCEMENTS_TTL=300
CACHE_PROGRAMS_TTL=600
CACHE_DASHBOARD_TTL=60
```

> **APP_KEY**: Run `php artisan key:generate --show` locally inside the `backend/` directory to generate a key. It looks like `base64:xxxxxxxx...`. Use the **same key** on both app-01 and app-02.

3. Click **Save**.

---

## Step 4 – Configure app-02 environment variables

Repeat Step 3 for **app-02**, with one change:

```env
APP_INSTANCE_ID=pupverify-app-02
```

Every other variable — including `APP_KEY` — must be **identical** to app-01. Session consistency across both instances depends on the same key and the same Redis connection.

---

## Step 5 – Set the Dockerfile path and run migrations on app-01

Railway needs to know where the Dockerfile is, because the root `railway.toml` points to `infrastructure/Dockerfile` but the services were created before that file existed.

1. Click **app-01** → **Settings** → **Build** section.
2. Set **Dockerfile Path** to `infrastructure/Dockerfile`.
3. Set **Root Directory** to `/` (the repo root, not `backend/`).
4. Click **app-01** → **Settings** → **Deploy** section.
5. Set **Health Check Path** to `/api/ping`.
6. Set **Health Check Timeout** to `100`.

Before redeploying app-01, run the database migrations once. Railway does not have a one-shot migrator service like the local compose stack, so you trigger it manually:

1. Click **app-01** → **Deploy** (trigger a fresh deployment to pick up the new env vars).
2. Wait for it to show **Active**.
3. Click **app-01** → **Settings** → **Deploy** → scroll to **Start Command** and temporarily set it to:

   ```
   php artisan migrate --force --seed && /usr/local/bin/entrypoint.sh
   ```

4. Trigger another deployment. This runs migrations + seeds, then starts Apache.
5. Once healthy, **remove the start command override** and redeploy one more time so it runs the normal entrypoint.

> **Alternative**: Use the Railway **Shell** tab on app-01 to run `php artisan migrate --force --seed` interactively once the service is running. This is simpler.

---

## Step 6 – Redeploy app-02

1. Apply the same Dockerfile and health-check settings as Step 5 to **app-02**.
2. Trigger a deployment.
3. app-02 does **not** need to run migrations — the database is already migrated by app-01.

Both services should now show **Active** (or switch from Sleeping to Active once a request hits them).

---

## Step 7 – Get the Railway private hostnames for app-01 and app-02

This is the information needed to configure the Nginx upstream.

1. Click **app-01** → **Settings** → **Networking** (or look in the **Connect** tab).
2. Find the **Private Domain** — it looks like:

   ```
   app-01.railway.internal
   ```

3. Find the **PORT** in the **Variables** tab. Railway typically assigns port `8080` as `$PORT`. The Apache entrypoint reads this value and binds Apache to it. Confirm by looking at the service variables or deploy logs.

4. Repeat for **app-02**.

Write down:
```
APP_01_HOST = app-01.railway.internal   (or whatever Railway shows)
APP_01_PORT = 8080                      (confirm from Variables tab)

APP_02_HOST = app-02.railway.internal
APP_02_PORT = 8080
```

> The service name in the private DNS matches the **service name** you see in the Railway dashboard. If the dashboard shows `app-02-production-2cbe...`, the private hostname will include that slug — check the Connect tab, do not guess.

---

## Step 8 – Update Nginx upstream configuration

Now that you have the real Railway private hostnames and ports, update the upstream file.

Open `infrastructure/nginx/conf.d/upstream.conf` and replace the two `server` lines:

**Before:**
```nginx
server app-01:8081
    max_fails=3
    fail_timeout=10s;

server app-02:8082
    max_fails=3
    fail_timeout=10s;
```

**After** (substitute your actual values):
```nginx
server app-01.railway.internal:8080
    max_fails=3
    fail_timeout=10s;

server app-02.railway.internal:8080
    max_fails=3
    fail_timeout=10s;
```

Commit this change:

```bash
git add infrastructure/nginx/conf.d/upstream.conf
git commit -m "feat(nginx): set Railway private upstream addresses for production"
git push
```

---

## Step 9 – Add the Nginx service on Railway

1. In the Railway dashboard, click **+ Add** → **GitHub Repo** → select **SAM-PUPVerify**.
2. Railway will detect the root `railway.toml` and try to use `infrastructure/Dockerfile` (the backend). Override this:
   - **Settings** → **Build** → **Root Directory**: set to `infrastructure/nginx`
   - **Dockerfile Path**: `Dockerfile` (relative to the root directory above)
   - Railway will now use `infrastructure/nginx/railway.toml` automatically.
3. Click **Settings** → **Deploy**:
   - **Health Check Path**: `/nginx-health`
   - **Health Check Timeout**: `30`
4. The Nginx service does **not** need any environment variables — the upstream addresses are baked into the config file at build time.
5. Click **Deploy**.

---

## Step 10 – Assign the public domain to Nginx

The Nginx service is the **only** service that should have a public domain.

1. Click the **Nginx** service → **Settings** → **Networking** → **Generate Domain** (or add a custom domain).
2. Railway assigns a URL like `pupverify.up.railway.app`. Copy it.
3. Do **not** generate domains for app-01, app-02, MySQL, or Redis.

---

## Step 11 – Set APP_URL and CORS_ALLOWED_ORIGINS

Now that you have the public domain, go back to app-01 and app-02 and update two variables.

On **both** app-01 and app-02 → **Variables**:

```env
APP_URL=https://pupverify.up.railway.app    ← your actual domain
CORS_ALLOWED_ORIGINS=https://pupverify.up.railway.app
```

Trigger redeployments of both app-01 and app-02 so they pick up the new values.

---

## Step 12 – Verify the deployment

Run these checks once all services are Active:

```bash
# 1. Nginx liveness
curl https://pupverify.up.railway.app/nginx-health

# Expected:
# {"status":"ok","service":"nginx-load-balancer"}

# 2. Backend liveness (confirms Nginx → Apache routing works)
curl https://pupverify.up.railway.app/api/ping

# Expected:
# {"status":"ok","server":"pupverify-app-01","version":"1.0.0","timestamp":"..."}

# 3. Full readiness (confirms MySQL + Redis are connected)
curl https://pupverify.up.railway.app/api/health

# Expected: "status":"ok" with database, cache, redis all "ok"

# 4. Load distribution (run several times, server field should alternate)
for i in 1 2 3 4; do
  curl -s https://pupverify.up.railway.app/api/ping | grep server
done

# 5. Frontend
curl -I https://pupverify.up.railway.app/
# Expected: HTTP/2 200, Content-Type: text/html

# 6. Vue Router (direct route should return index.html, not 404)
curl -I https://pupverify.up.railway.app/check
curl -I https://pupverify.up.railway.app/admin/login
```

---

## Environment variable reference

### Both app-01 and app-02 (must be identical except APP_INSTANCE_ID)

| Variable | Value |
|---|---|
| `APP_KEY` | Same base64 key on both instances |
| `APP_INSTANCE_ID` | `pupverify-app-01` / `pupverify-app-02` |
| `APP_URL` | Your Nginx public domain (set after Step 10) |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `REDIS_HOST` | `${{Redis.REDISHOST}}` |
| `REDIS_PASSWORD` | `${{Redis.REDISPASSWORD}}` |
| `REDIS_PORT` | `${{Redis.REDISPORT}}` |
| `SESSION_DRIVER` | `redis` |
| `CACHE_STORE` | `redis` |
| `TRUSTED_PROXIES` | `*` |
| `CORS_ALLOWED_ORIGINS` | Your Nginx public domain (set after Step 10) |

### Nginx service

No environment variables needed. Everything is in the config files baked into the image.

---

## Service topology

```
Internet (HTTPS)
       │
       ▼
  Railway Edge
  (TLS termination)
       │  plain HTTP
       ▼
  pupverify-nginx          ← only service with a public domain
  infrastructure/nginx/
       │
       │  Railway private network
       ├──────────────────────┐
       ▼                      ▼
  app-01.railway.internal   app-02.railway.internal
  Apache + Laravel          Apache + Laravel
  infrastructure/Dockerfile
       │                      │
       └──────────┬───────────┘
                  │
         ┌────────┴────────┐
         ▼                 ▼
      MySQL           Redis
  (managed)         (managed)
```

---

## Troubleshooting

### app-01 / app-02 sleeping after deploy

Railway puts services to sleep when there is no traffic on the Hobby plan. Once the Nginx service is up and health checks start hitting `/api/ping`, the services will wake and stay active.

### 502 Bad Gateway from Nginx

1. Check the Nginx deploy logs: Railway → Nginx → **Logs** tab. Look for `upstream timed out` or `host not found`.
2. If `host not found in upstream`: the private hostnames in `upstream.conf` are wrong. Re-check Step 7 and re-deploy Nginx after correcting them.
3. If `connection refused`: the app service is sleeping or starting. Wait 30 seconds and retry.

### `upstream.conf` has the wrong port

The Apache entrypoint reads `$PORT` from Railway's injected environment. If Railway assigns a port other than 8080 (check the Variables tab on app-01), update `upstream.conf` and push.

### Migrations not run / 500 errors from Laravel

SSH into the app-01 service using Railway's **Shell** tab and run:

```bash
php artisan migrate --force
php artisan db:seed --force   # only if you need seed data
```

### CORS errors in the browser

`CORS_ALLOWED_ORIGINS` on app-01 and app-02 must match the exact origin the browser sends. Check the browser console for the blocked origin and ensure it matches what is set in that variable (including `https://`).

### Sessions lost between requests (admin logged out unexpectedly)

Confirm `SESSION_DRIVER=redis` and `CACHE_STORE=redis` are set on **both** app-01 and app-02 and that both point to the same Redis host.

### Railway shared variable reference syntax

Railway lets you reference another service's variables as `${{ServiceName.VARIABLE_NAME}}`. For example, `${{MySQL.MYSQLHOST}}` pulls the host from Railway's managed MySQL service automatically, so you never hard-code credentials.
