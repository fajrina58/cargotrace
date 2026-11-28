# CargoTrace — Global Shipment Visibility & Tracking Platform

[![Live Demo](https://img.shields.io/badge/Live%20Demo-cargotrace--production.up.railway.app-087BFA?style=for-the-badge&logo=railway&logoColor=white)](https://cargotrace-production-2b209481.up.railway.app)
[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://php.net)
[![Tests](https://img.shields.io/badge/PHPUnit-99%20Passed-brightgreen.svg)]()
[![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-v3.x-38B2AC.svg)](https://tailwindcss.com)

> 🌐 **Live Production Website:** [https://cargotrace-production-2b209481.up.railway.app](https://cargotrace-production-2b209481.up.railway.app)  
> **Antigravity Final Project (UAS) — Web Programming 2**  
> Build a software portfolio project—not just a CRUD website.

---

## 1. Project Overview

**CargoTrace** is a global shipment visibility and tracking platform tailored for logistics operators and shipping customers. The platform addresses fragmented shipment data, poor real-time milestone visibility, untracked logistics exceptions, and lack of deterministic delay calculations.

### Key Capabilities
- **Shipment Lifecycle State Machine:** Strict status transitions (`CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`). Terminal status `DELIVERED` cannot transition backwards.
- **Append-Only Tracking Event Stream:** Chronological, immutable checkpoint tracking with geographic coordinates (`DECIMAL(10, 7)`) and exception flags.
- **Deterministic ETA & Delay Engine:** Clear delay calculation comparing estimated arrival (ETA) against initial expected arrival. Configurable delay thresholds per evaluation group (e.g. Group A: 12h, Group B: 18h, Group C: 24h) with severity classifications (`NONE`, `LOW`, `MEDIUM`, `HIGH`).
- **Operational Exception Management:** End-to-end resolution tracking across 6 required incident types (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`).
- **Role-Based Access Control (RBAC):** Server-side authorization enforcing strict boundaries across **Administrator**, **Logistics Operator**, and **Customer** roles for both Web UI and REST API.
- **Dual Authentication Layer:** Web session auth (Laravel Breeze Blade) and stateless Bearer token auth (Laravel Sanctum).

---

## 2. Tech Stack

- **Backend Framework:** [Laravel 12](https://laravel.com)
- **Runtime:** PHP 8.2.12
- **Database:** MySQL 8.x (XAMPP environment) / SQLite (in-memory test suite)
- **Frontend & UI:** Blade Templates, [Tailwind CSS](https://tailwindcss.com), [Vite](https://vitejs.dev), Vanilla JavaScript
- **API Security:** [Laravel Sanctum](https://laravel.com/docs/sanctum)
- **Automated Testing:** [PHPUnit 11](https://phpunit.de)

---

## 3. Project Documentation

Comprehensive technical specifications and verified deliverables are available in the [`docs/`](file:///c:/xampp/htdocs/cargotrace/docs) directory:
- [docs/ERD.md](file:///c:/xampp/htdocs/cargotrace/docs/ERD.md) &mdash; Complete database design, data dictionary for 11 tables, and constraint mapping.
- [docs/architecture.md](file:///c:/xampp/htdocs/cargotrace/docs/architecture.md) &mdash; Multi-tier service layer architecture and external API strategy.
- [docs/use-cases.md](file:///c:/xampp/htdocs/cargotrace/docs/use-cases.md) &mdash; Detailed use cases and RBAC permission matrix.
- [docs/API.md](file:///c:/xampp/htdocs/cargotrace/docs/API.md) &mdash; Complete REST API endpoint reference and JSON schemas.
- [docs/postman/cargotrace_collection.json](file:///c:/xampp/htdocs/cargotrace/docs/postman/cargotrace_collection.json) &mdash; Production-ready Postman collection with auto-token script.
- [docs/test_evidence.md](file:///c:/xampp/htdocs/cargotrace/docs/test_evidence.md) &mdash; Test execution evidence verifying 99 passing tests (422 assertions).

---

## 4. Getting Started & Installation

### Prerequisites
- PHP >= 8.2.0 (with `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl` extensions enabled)
- Composer >= 2.x
- Node.js >= 18.x and npm
- MySQL (e.g. XAMPP MySQL service running on port 3306)

### Step-by-Step Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/your-repo/cargotrace.git
   cd cargotrace
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Configure Environment File:**
   ```bash
   copy .env.example .env
   ```
   Open `.env` and verify database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Generate Application Key:**
   ```bash
   php artisan key:generate
   ```

5. **Run Migrations & Database Seeder:**
   Make sure the `cargotrace` database exists in MySQL, then run:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Build Frontend Assets:**
   ```bash
   npm install
   npm run build
   ```

7. **Start the Development Server:**
   ```bash
   php artisan serve
   ```
   Access the application at [http://localhost:8000](http://localhost:8000).

---

## 5. Seeded Demo Accounts

The database seeder pre-populates the following accounts for evaluation and code ownership interviews:

| Role | Name | Email | Password | Allowed Access |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | System Administrator | `admin@cargotrace.com` | `password` | Global Access, Users, Master Data, Audit Logs |
| **Logistics Operator** | Logistics Operator | `operator@cargotrace.com` | `password` | Shipments, Tracking Checkpoints, Exceptions |
| **Customer** | Budi Santoso | `customer@cargotrace.com` | `password` | Scoped to own shipments, Timeline, Route Map |
| **Customer** | Siti Rahma | `customer2@cargotrace.com` | `password` | Scoped to own shipments |

*Note: All passwords are securely hashed using Bcrypt.*

---

## 6. Running Automated Tests

CargoTrace includes a test suite covering authentication, role middleware verification, and REST API contract behavior. Tests run using in-memory SQLite for speed and isolation:

```bash
php artisan test
```

### Test Suite Summary
- **Unit & Feature Tests:** 99 tests, 422 assertions (100% passing).
- **Coverage Areas:**
  - Valid and invalid web login workflows
  - Role-based redirection and access control
  - Server-side role middleware blocking unauthorized access (`403 Forbidden`)
  - REST API Registration (`201 Created`, strictly auto-assigning `CUSTOMER` role)
  - REST API Login (`200 OK` with Sanctum Bearer token) and Invalid Login (`401 Unauthorized`)
  - Protected API routes (`401 Unauthorized` without token)
  - Token Revocation (`/api/logout`)
  - Master Carriers management (CRUD by Admin, non-admin blocked, Web & API)
  - Master Locations management (CRUD by Admin, coordinate validation, non-admin blocked, Web & API)
  - Shipments management (Creation by Operator/Admin with items, auto-numbering, initial tracking event and audit log, Web & API)
  - Customer data isolation (Customer cannot view other customers' shipments & receives 403, Web & API)
  - Soft-delete shipments (restricted to Administrator only, Web & API)
  - Shipment lifecycle state machine validation (`CREATED` -> `BOOKED` -> `PICKED_UP` -> `IN_TRANSIT` -> `DELIVERED`, Web & API)
  - Invalid skip transitions and backward rewind transitions rejected (`422 Unprocessable Content`)
  - Terminal state `DELIVERED` immutability (cannot modify delivered shipments)
  - Automatic `actual_departure` and `actual_arrival` timestamp generation
  - Append-only tracking checkpoint stream and timeline (`GET` and `POST /api/shipments/{id}/tracking`)
  - Customer in-app notification dispatch on status changes, delay warnings, and operational incident alerts
  - Coordinate range validation (`latitude` between -90 and 90, `longitude` between -180 and 180)
  - Deterministic ETA & delay calculation comparing dynamic ETA against baseline schedule
  - Severity classification: `NONE`, `LOW` (0-6h), `MEDIUM` (6-24h), `HIGH` (>24h)
  - Configurable threshold rule scenarios per group (Group A: 12h, Group B: 18h, Group C: 24h)
  - Operational Exception reporting across all 6 mandatory incident types (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`)
  - Full exception lifecycle management (`OPEN` -> `INVESTIGATING` -> `RESOLVED`) with mandatory resolution notes and resolver tracking
  - Live Weather API integration via Open-Meteo with graceful timeout/offline degradation and compliance disclaimer
  - Geocoding and reverse geocoding via OpenStreetMap / Nominatim with policy-compliant User-Agent
  - Interactive Leaflet.js route map plotting origin, chronological checkpoints, exception pins, destination, and polyline
  - REST API endpoints for GeoJSON route map data (`/api/shipments/{id}/map-data`) and live weather (`/api/shipments/{id}/weather`)
  - Database-driven dashboard metrics calculation (total shipments, in-transit, delivered, delayed, open exceptions, on-time delivery rate, delay rate, exception rate, avg delay duration, status and carrier distributions)
  - In-app notification center (listing, unread count badge, mark individual notification as read, mark all notifications as read, Web & API)
  - Multi-filter shipment search (tracking number, cargo type, status, carrier, delay flag, date range `date_from`/`date_to`, sorting)
  - Security HTTP headers enforcement (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy`, `Permissions-Policy`)
  - API rate limiting and brute force protection (`429 Too Many Requests` on repeated login/register)
  - Mass assignment protection strictly preventing privilege escalation to `ADMIN`
  - Zero sensitive field leakage (`password` and `remember_token` hidden from all JSON responses)
  - SQL injection immunity on search and filter parameters (parameterized Eloquent bindings)
  - XSS payload escaping across all Blade views
  - Standardized JSON error envelopes (401, 403, 404, 422, 429, 500) with complete absence of stack trace leakage (`trace`, `file`, `line`)

---

## 7. REST API Endpoints (Milestones P8, P9, P10, P11, P12 & P13)

All API responses follow a consistent JSON envelope with standard HTTP status codes (`200`, `201`, `401`, `403`, `404`, `422`):

### 7.1. Authentication
- `POST /api/register` &mdash; Register customer user (`201 Created`).
- `POST /api/login` &mdash; Authenticate and obtain Sanctum API token (`200 OK`).
- `POST /api/logout` &mdash; Revoke API token (`200 OK`).
- `GET /api/user` &mdash; Retrieve authenticated user profile (`200 OK`).

### 7.2. Shipments & Status Transition (Slide 06 & Slide 12)
- `GET /api/shipments` &mdash; Paginated shipments list (server-side filtering & role-scoped: Customer sees only own; Operator/Admin sees all).
- `POST /api/shipments` &mdash; Create shipment + items + initial tracking checkpoint (Operator/Admin).
- `GET /api/shipments/{id}` &mdash; Detailed shipment with manifest items & tracking stream (enforces Customer owner isolation).
- `PUT/PATCH /api/shipments/{id}` &mdash; Update shipment specifications (Operator/Admin).
- `DELETE /api/shipments/{id}` &mdash; Soft delete shipment (Admin only).
- `POST /api/shipments/{id}/transition` &mdash; Advance status through validated lifecycle (`CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`) with operational notes (Operator/Admin).
- `PATCH /api/shipments/{id}/eta` &mdash; Update dynamic ETA, recalculate deterministic delay duration and severity, and evaluate group threshold breaches (Operator/Admin).
- `GET /api/shipments/{id}/map-data` &mdash; Structured coordinates, bounding boxes, route polyline, and tile attribution for Leaflet.js rendering (Slide 09).
- `GET /api/shipments/{id}/weather` &mdash; Live environmental weather reports at current transit position and destination facility via Open-Meteo (Slide 09).

### 7.3. Tracking Checkpoints & Timeline (Slide 07 & Slide 12)
- `GET /api/shipments/{id}/tracking` &mdash; Chronological append-only tracking checkpoints and current geographic position (Customer sees own shipment; Operator/Admin sees all).
- `POST /api/shipments/{id}/tracking` &mdash; Append a new in-transit tracking checkpoint with precision coordinates, notes, and optional exception flag (Operator/Admin).

### 7.4. Operational Exceptions & Incidents (Slide 08 & Slide 12)
- `GET /api/shipments/{id}/exceptions` &mdash; List operational exceptions for a shipment (Customer sees own shipment; Operator/Admin sees all).
- `POST /api/shipments/{id}/exceptions` &mdash; Report a new incident across 6 exception types with severity and details (Operator/Admin).
- `PATCH /api/exceptions/{id}` &mdash; Advance incident lifecycle (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED` with resolution notes) (Operator/Admin).

### 7.5. Related Master Resources (Slide 12)
- `GET /api/carriers` &mdash; List active carriers.
- `POST /api/carriers` &mdash; Create new carrier (Admin only).
- `GET /api/locations` &mdash; List logistics ports and hubs.
- `POST /api/locations` &mdash; Create location with precision coordinates (Admin only).

### 7.6. Analytics Dashboard & In-App Notifications (Slide 10 & Slide 11)
- `GET /api/dashboard/metrics` &mdash; Scoped metrics, operational KPIs, status distribution, and carrier volume.
- `GET /api/notifications` &mdash; User's notifications list with unread counter.
- `PATCH /api/notifications/{id}/read` &mdash; Mark a specific notification as read.
- `POST /api/notifications/mark-all-read` &mdash; Mark all user notifications as read.

Example Login Response (`200 OK`):
```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "System Administrator",
      "email": "admin@cargotrace.com",
      "role": "ADMIN",
      "phone": "+62-811-0000-001"
    },
    "token": "1|abc12345...",
    "token_type": "Bearer"
  }
}
```

---

## 8. Known Limitations & Future Work

### Known Limitations
- **Synthetic Operations Data:** Shipments, carrier routes, and tracking checkpoints are seeded/operator-entered rather than connected to live carrier EDI/AIS transponders.
- **Weather Context Only:** Live Open-Meteo weather data provides operational context at hub coordinates and does not automatically trigger delay calculations or ML predictions.
- **Local Queue/Email:** Notifications are stored in-app in the database; external SMTP email dispatch depends on production mail credentials.

### Future Work
- Real-time AIS vessel / GPS hardware webhook integration for automated checkpoint ingestion.
- Automated PDF Bill of Lading & manifest export.
- Multi-currency freight billing and SLA analytics.

---

## 9. License & Attribution

- Built as an academic portfolio project for Web Programming 2 (UAS).
- **Frameworks & Libraries:** Laravel 12 (MIT), Laravel Breeze (MIT), Laravel Sanctum (MIT), Tailwind CSS (MIT), Vite (MIT), PHPUnit (BSD-3-Clause), Leaflet.js (BSD-2-Clause).
- **External Data & Map Providers:** OpenStreetMap / Google Maps tile layers, Open-Meteo Weather API, and Nominatim Geocoding API.
- **Deployment:** Hosted on [Railway](https://railway.com) (`https://cargotrace-production-2b209481.up.railway.app`).
