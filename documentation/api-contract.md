# PUPVerify – API Contract

This document defines the expected API endpoints, request formats, and response structures for the Laravel backend.

All endpoints are prefixed with `/api`. The base URL is configured via `VITE_API_BASE_URL` in the frontend `.env` file.

---

## Authentication

### POST /api/auth/login

Authenticate an administrator.

**Request**
```json
{
  "email": "admin@pup.edu.ph",
  "password": "password"
}
```

**Response 200**
```json
{
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Super Administrator",
    "email": "admin@pup.edu.ph",
    "role": "super_admin"
  }
}
```

**Response 401**
```json
{
  "message": "Invalid email or password."
}
```

---

### POST /api/auth/logout

Revoke the current bearer token. Requires `Authorization: Bearer {token}`.

**Response 200**
```json
{
  "message": "Logged out successfully."
}
```

---

## Public – Results Checking

### POST /api/results/check

Look up an applicant's examination result.

**Request**
```json
{
  "examination_number": "PUP-2025-00001",
  "date_of_birth": "2007-04-15"
}
```

**Response 200**
```json
{
  "applicant": {
    "full_name": "Juan Santos Dela Cruz",
    "examination_number": "PUP-2025-00001"
  },
  "result": {
    "status": "PASSED",
    "pupcet_total_score": 82.50,
    "remarks": null,
    "released_at": "2025-03-15T08:00:00Z"
  },
  "examination": {
    "name": "PUPCET Academic Year 2025–2026 (Batch A)",
    "exam_date": "2025-02-16",
    "school_year": "2025-2026"
  },
  "program": {
    "code": "BSCS",
    "name": "Bachelor of Science in Computer Science",
    "college": "College of Computer and Information Sciences",
    "campus": "Sta. Mesa"
  }
}
```

**Response 404**
```json
{
  "message": "No record found. Please verify your examination number and date of birth."
}
```

**Result statuses:** `PASSED` | `FAILED` | `PENDING` | `ON_HOLD`

---

## Public – Announcements

### GET /api/announcements

Fetch published announcements for the public portal.

**Response 200**
```json
[
  {
    "id": 1,
    "title": "PUPCET 2025 Results Now Available",
    "slug": "pupcet-2025-results-now-available",
    "content": "...",
    "category": "results",
    "is_pinned": true,
    "published_at": "2025-03-15T08:00:00Z"
  }
]
```

---

## Admin – Dashboard

### GET /api/admin/dashboard/stats

**Response 200**
```json
{
  "total_applicants": 1500,
  "total_examinations": 3,
  "passed_count": 820,
  "failed_count": 310,
  "pending_count": 250,
  "on_hold_count": 120,
  "results_by_status": [
    { "status": "PASSED",  "count": 820 },
    { "status": "FAILED",  "count": 310 },
    { "status": "PENDING", "count": 250 },
    { "status": "ON_HOLD", "count": 120 }
  ],
  "recent_activities": [ /* audit log entries */ ]
}
```

---

## Admin – Applicants

### GET /api/admin/applicants

Query params: `search`, `page`, `per_page`

**Response 200**
```json
{
  "data": [
    {
      "id": 1,
      "examination_number": "PUP-2025-00001",
      "surname": "Dela Cruz",
      "first_name": "Juan",
      "middle_name": "Santos",
      "date_of_birth": "2007-04-15",
      "strand": "STEM",
      "school_year": "2025-2026",
      "batch_number": "Batch A"
    }
  ],
  "total": 1500,
  "page": 1,
  "per_page": 10,
  "last_page": 150
}
```

### POST /api/admin/applicants

Create a new applicant record.

**Request body:** Same fields as the applicant object above.

### PUT /api/admin/applicants/{id}

Update an applicant record.

### DELETE /api/admin/applicants/{id}

Soft-delete an applicant record.

---

## Admin – Examinations

### GET /api/admin/examinations

**Response 200** – Array of examination objects:
```json
[
  {
    "id": 1,
    "code": "PUPCET-2025-A",
    "name": "PUPCET Academic Year 2025–2026 (Batch A)",
    "school_year": "2025-2026",
    "batch_number": "Batch A",
    "exam_date": "2025-02-16",
    "results_release_at": "2025-03-15T08:00:00Z",
    "status": "published",
    "description": "..."
  }
]
```

### POST /api/admin/examinations
### PUT /api/admin/examinations/{id}
### DELETE /api/admin/examinations/{id}

---

## Admin – Results

### GET /api/admin/results

Query params: `search`, `status`, `examination_id`, `page`, `per_page`

**Response 200**
```json
{
  "data": [
    {
      "id": 1,
      "applicant_id": 1,
      "examination_id": 1,
      "program_id": 1,
      "status": "PASSED",
      "pupcet_total_score": 82.50,
      "remarks": null,
      "released_at": "2025-03-15T08:00:00Z",
      "applicant_name": "Juan Dela Cruz",
      "examination_number": "PUP-2025-00001",
      "examination_name": "PUPCET AY 2025–2026 (Batch A)",
      "program_name": "Bachelor of Science in Computer Science"
    }
  ],
  "total": 1500,
  "page": 1,
  "per_page": 10,
  "last_page": 150
}
```

### PUT /api/admin/results/{id}

Update a result record (status, score, remarks).

### POST /api/admin/results/import

Bulk import results from a CSV file.

**Request:** `multipart/form-data` with field `file` (CSV).

---

## Admin – Announcements

### GET /api/admin/announcements

Returns all announcements (published and draft).

### POST /api/admin/announcements

```json
{
  "title": "...",
  "content": "...",
  "category": "general",
  "is_pinned": false
}
```

### PUT /api/admin/announcements/{id}
### DELETE /api/admin/announcements/{id}

### PATCH /api/admin/announcements/{id}/publish

Publish an announcement.

### PATCH /api/admin/announcements/{id}/unpublish

Unpublish an announcement.

---

## Admin – Audit Logs

### GET /api/admin/audit-logs

Query params: `search`, `action_type`, `module_name`, `user_id`, `page`, `per_page`

**Response 200**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "username": "admin@pup.edu.ph",
      "user_role": "super_admin",
      "log_category": "AUTH",
      "action_type": "LOGIN",
      "module_name": "Authentication",
      "description": "Administrator logged in.",
      "ip_address": "192.168.1.10",
      "created_at": "2025-04-10T14:30:00Z"
    }
  ],
  "total": 500,
  "page": 1,
  "per_page": 10,
  "last_page": 50
}
```

---

## Admin – Users

### GET /api/admin/users

Returns all administrator accounts.

### POST /api/admin/users

```json
{
  "name": "New Admin",
  "email": "newadmin@pup.edu.ph",
  "role": "admin",
  "password": "..."
}
```

### PUT /api/admin/users/{id}
### PATCH /api/admin/users/{id}/toggle-active

Toggle the `is_active` status.

### DELETE /api/admin/users/{id}

Soft-delete the user account.

---

## Common Response Formats

### Validation Error – 422
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": ["Validation message."]
  }
}
```

### Unauthorized – 401
```json
{
  "message": "Unauthenticated."
}
```

### Forbidden – 403
```json
{
  "message": "This action is unauthorized."
}
```

### Not Found – 404
```json
{
  "message": "Resource not found."
}
```

---

## Authentication

All `/api/admin/*` endpoints require a bearer token:

```
Authorization: Bearer {token}
```

Tokens are issued by `POST /api/auth/login` and stored in `localStorage` by the frontend. The Axios instance in `frontend/src/services/api.js` attaches this token automatically to every request.
