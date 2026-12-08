# PUPVerify – Frontend Service Setup on Railway

## What this does

Deploys the Vue 3 SPA as its own Railway service, separate from the Nginx load balancer. After setup:

| Service | Responsibility | Public? |
|---|---|---|
| **frontend** | Serves the Vue 3 SPA | ✅ Yes – new public domain |
| **Nginx LB** | API reverse proxy to app-01 & app-02 | Optional – can go internal-only |
| **app-01 / app-02** | Laravel backend | No |
| **MySQL / Redis / MinIO** | Data layer | No |

Request flow:

```
Browser
  │
  ▼
frontend service  (pupverify-frontend.up.railway.app)
  │  /api/* fetch calls → Nginx LB public URL
  ▼
Nginx LB  (sam-pupverify-production-e1bc699c.up.railway.app)
  │
  ├── app-01.railway.internal:8080
  └── app-02.railway.internal:8080
```

---

## Code status: ✅ Done

All three files are already committed in the repository. No code changes needed.

| File | Purpose |
|---|---|
| `frontend/Dockerfile` | Two-stage build: `node:22-alpine` runs `npm run build`, then `nginx:1.27-alpine` serves `dist/` |
| `frontend/nginx.conf` | Static file server with long-cache on `/assets/`, Vue Router fallback, and `/health` endpoint |
| `frontend/railway.toml` | Tells Railway to use the Dockerfile and health-check `/health` |

---

## Setup checklist

Work through these steps in the Railway dashboard.

### Step 1 — Push the code

```bash
git add frontend/Dockerfile frontend/nginx.conf frontend/railway.toml
git commit -m "feat(frontend): add standalone Railway service files"
git push
```

---

### Step 2 — Create the frontend service

1. Open your **PUPVerify** project → **production** environment.
2. Click **+ Add** → **GitHub Repo** → select **SAM-PUPVerify**.
3. Railway will detect the root `railway.toml` (Nginx). Override it:
   - **Settings → Build → Root Directory**: `frontend`
   - **Dockerfile Path**: `Dockerfile` *(relative to the root directory above)*
4. **Settings → Deploy**:
   - **Health Check Path**: `/health`
   - **Health Check Timeout**: `30`
5. **Don't deploy yet** — set the variable first.

---

### Step 3 — Set the build variable

Vite bakes `VITE_*` variables into the compiled JS at build time. Railway injects the Variables tab values as Docker build args automatically.

1. Click the **frontend** service → **Variables** tab.
2. Add:

   | Variable | Value |
   |---|---|
   | `VITE_API_BASE_URL` | `https://sam-pupverify-production-e1bc699c.up.railway.app/api` |

   > The `/api` suffix matches the base URL in `frontend/src/services/api.js` —
   > `axios` uses this as `baseURL`, so all requests go to `/api/announcements`,
   > `/api/admin/...`, etc.

3. Click **Save**.

---

### Step 4 — Deploy

1. Click **Deploy** on the frontend service.
2. Watch the **Build Logs** — it runs `npm ci` then `npm run build` (Vite + Tailwind).
3. Wait for status **Active**.

If the build fails, check [Troubleshooting](#troubleshooting) below.

---

### Step 5 — Generate a public domain

1. Click the **frontend** service → **Settings → Networking → Generate Domain**.
2. Railway assigns a URL like `pupverify-frontend.up.railway.app`. Copy it.

---

### Step 6 — Update CORS on the backend

The browser now sends requests from `https://pupverify-frontend.up.railway.app`
to the Nginx/backend URL. Laravel must allow this origin.

On **both app-01 and app-02** → **Variables**, update or add:

```
CORS_ALLOWED_ORIGINS=https://pupverify-frontend.up.railway.app
```

If you need to keep the old Nginx public URL working during transition, comma-separate both:

```
CORS_ALLOWED_ORIGINS=https://pupverify-frontend.up.railway.app,https://sam-pupverify-production-e1bc699c.up.railway.app
```

Trigger a redeployment of both app instances so the change takes effect.

---

### Step 7 — Verify

Run each check and confirm the expected response:

```bash
# 1. Frontend loads
curl -I https://pupverify-frontend.up.railway.app/
# Expected: HTTP/2 200, Content-Type: text/html

# 2. Health check
curl https://pupverify-frontend.up.railway.app/health
# Expected: {"status":"ok","service":"frontend"}

# 3. Vue Router deep links (must not 404)
curl -I https://pupverify-frontend.up.railway.app/check
curl -I https://pupverify-frontend.up.railway.app/admin/login
# Expected: HTTP/2 200

# 4. API still reachable
curl https://sam-pupverify-production-e1bc699c.up.railway.app/api/ping
# Expected: {"status":"ok","server":"pupverify-app-01",...}

# 5. CORS headers on the backend (replace URL with your actual frontend domain)
curl -I -H "Origin: https://pupverify-frontend.up.railway.app" \
  https://sam-pupverify-production-e1bc699c.up.railway.app/api/ping
# Expected: Access-Control-Allow-Origin: https://pupverify-frontend.up.railway.app
```

---

## Optional: proxy API through the frontend (single public URL)

If you want one entry point for both the SPA and API calls, add a proxy block
to `frontend/nginx.conf` **before** the `location /` block:

```nginx
# Proxy /api/* to the Nginx LB over Railway's internal network
location /api/ {
    proxy_pass         http://<nginx-private-domain>.railway.internal:80/api/;
    proxy_http_version 1.1;
    proxy_set_header   Host              $host;
    proxy_set_header   X-Real-IP         $remote_addr;
    proxy_set_header   X-Forwarded-For   $proxy_add_x_forwarded_for;
    proxy_set_header   X-Forwarded-Proto $scheme;
    proxy_set_header   Connection        "";
    proxy_read_timeout 65s;
    resolver           fd12::10 valid=10s;  # Railway internal DNS
}
```

Then change the frontend variable to:

```
VITE_API_BASE_URL=/api
```

This triggers a rebuild. The Nginx LB no longer needs a public domain. Update
`CORS_ALLOWED_ORIGINS` on both app instances to the **frontend** URL only.

> Find `<nginx-private-domain>` under **Nginx service → Settings → Networking → Private Networking**.

---

## Troubleshooting

### Build fails: `vite: not found`

Railway builds from the `frontend/` root directory. If the error appears,
confirm the Dockerfile `WORKDIR` is `/app` and the `COPY package.json` line
doesn't double-nest a `frontend/` prefix.

### CORS errors in the browser console

1. `CORS_ALLOWED_ORIGINS` on both app-01 and app-02 must match the frontend origin **exactly**: include `https://`, no trailing slash.
2. Both instances must be redeployed after the variable change.
3. If you use a custom domain on the frontend, the custom domain is what the browser sends as the `Origin` header — add it to `CORS_ALLOWED_ORIGINS`.

### Vue Router routes return 404

The `try_files $uri $uri/ /index.html;` directive in `frontend/nginx.conf` handles this. If 404s appear, check the build log for the line `COPY nginx.conf /etc/nginx/conf.d/default.conf` — it must succeed.

### `VITE_API_BASE_URL` is empty in production

Vite bakes the variable at build time. If you added the variable **after** the last deploy, trigger a fresh deployment from the Railway dashboard. Railway passes it as a Docker build arg on the next build.

---

## Final service topology

```
Browser
  │
  ▼
frontend (pupverify-frontend.up.railway.app)
Nginx 1.27-alpine — Vue 3 SPA + /health probe
  │
  │  /api/* fetch (cross-origin to Nginx LB public URL)
  ▼
Nginx LB (sam-pupverify-production-e1bc699c.up.railway.app)
  │
  ├── app-01.railway.internal:8080  (Apache + PHP + Laravel)
  └── app-02.railway.internal:8080  (Apache + PHP + Laravel)
         │
         ├── MySQL
         ├── Redis
         └── MinIO
```
