# PUPVerify – Admission Results Verification Portal

> **Your Gateway to What's Next.**

PUPVerify is a web-based portal that allows PUP applicants to check their entrance examination results online. Administrators can manage applicants, examinations, results, announcements, and system users.

---

## Project Structure

```
pupverify/
├── frontend/          Vue 3 + Vite single-page application
├── backend/           Laravel 13 API (not yet implemented)
├── infrastructure/    Docker, Apache, and Nginx configuration
├── documentation/     API contracts and project documentation
├── .gitignore
└── README.md
```

---

## Frontend Setup

### Prerequisites

- Node.js 18 or higher
- npm 9 or higher

### Install and run

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

The application will be available at **http://localhost:5173**.

### Build for production

```bash
cd frontend
npm run build
```

---

## Backend Setup (future)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The backend API will be available at **http://localhost:8000**.

---

## Demo Credentials

**Public portal:** Visit `/check` and use:
- Examination Number: `PUP-2025-00001`
- Date of Birth: `2007-04-15`

**Admin portal:** Visit `/admin/login` and use any of:
| Email | Password | Role |
|---|---|---|
| superadmin@pup.edu.ph | password | Super Admin |
| admissions@pup.edu.ph | password | Admin |
| records@pup.edu.ph | password | Staff |

---

## Technology Stack

| Layer | Technology |
|---|---|
| Frontend framework | Vue 3 |
| Build tool | Vite |
| Routing | Vue Router 4 |
| State management | Pinia |
| Styling | Tailwind CSS v4 |
| HTTP client | Axios |
| Backend | Laravel 13 (pending) |
| Database | MySQL |
| Cache / sessions | Redis |
| Application web server | Apache 2.4 |
| Reverse proxy / load balancer | Nginx |
| Containerization | Docker |
| Deployment | Railway |
| Performance testing | k6 |

---

## Infrastructure Setup (Stage 2)

### Local load-balancer test stack

Before starting, build the Vue 3 frontend so Nginx can serve it:

```bash
cd frontend
npm install
npm run build
cd ..
```

Start the full stack (Nginx + two simulated backend servers):

```bash
docker compose up --build
```

Verify Nginx is running:

```bash
curl http://localhost/nginx-health
```

Test traffic distribution across both simulated backends:

```bash
for i in $(seq 1 10); do curl -s http://localhost/api/ping; echo; done
```

Simulate a backend failure:

```bash
docker compose stop app-01
# Requests should continue via app-02
docker compose start app-01
# Both backends active again
```

Stop the stack:

```bash
docker compose down
```

### Infrastructure files

| File | Purpose |
|---|---|
| `infrastructure/nginx/Dockerfile` | Nginx container definition |
| `infrastructure/nginx/nginx.conf` | Global Nginx settings |
| `infrastructure/nginx/conf.d/upstream.conf` | Backend pool (least_conn) |
| `infrastructure/nginx/conf.d/default.conf` | Virtual host, routing, proxy config |
| `infrastructure/nginx/test-servers/` | Lightweight test servers (dev/test only) |
| `infrastructure/apache/apache.conf` | Apache VirtualHost configuration |
| `infrastructure/apache/entrypoint.sh` | Apache container startup script |
| `infrastructure/Dockerfile` | Apache + Laravel application image |
| `docker-compose.yml` | Local development / test stack |
| `docker-compose.prod-template.yml` | Production layout reference |

### Load testing

Requires [k6](https://k6.io/docs/get-started/installation/) and a running stack.

```bash
k6 run tests/load/basic-load-test.js      # distribution + latency
k6 run tests/load/stress-test.js          # peak-load capacity
k6 run tests/load/availability-test.js    # failover + recovery
```

See [`documentation/nginx-load-balancer.md`](documentation/nginx-load-balancer.md) for the full deployment guide.

---

## Development Status

- ✅ Project reorganization complete
- ✅ Frontend foundation (Vue 3, Vite, Tailwind, Router, Pinia)
- ✅ Public portal (Landing, Results Checker, Results Display)
- ✅ Admin portal (Dashboard, Applicants, Examinations, Results, Announcements, Audit Logs, Users)
- ✅ Centralized mock data and service layer
- ✅ API contract documented
- ✅ Nginx load balancer implemented (Stage 2)
- ✅ Docker Compose stack with two simulated backends
- ✅ k6 performance test scripts
- ⏳ Laravel backend implementation
- ⏳ Database integration
- ⏳ End-to-end load-balancer testing (requires Laravel backend + Docker Desktop running)
- ⏳ Railway production deployment (requires backend services)

See [`documentation/api-contract.md`](documentation/api-contract.md) for planned API endpoints.  
See [`documentation/nginx-load-balancer.md`](documentation/nginx-load-balancer.md) for infrastructure documentation.
