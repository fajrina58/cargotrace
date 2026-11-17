# CargoTrace REST API Documentation

This document describes the REST API endpoints provided by the **CargoTrace** Global Shipment Visibility & Tracking Platform.

- **Base URL:** `http://localhost:8000/api`
- **Protocol:** HTTP/1.1 or HTTP/2
- **Data Format:** JSON (`Accept: application/json`, `Content-Type: application/json`)
- **Authentication:** Bearer Token via Laravel Sanctum (`Authorization: Bearer <token>`)

---

## 1. Standard Response Envelope

All API responses follow a predictable JSON envelope structure:

### Success Response (`200 OK` / `201 Created`)
```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": { ... },
  "meta": { ... }
}
```

### Error Response (`401`, `403`, `404`, `422`, `429`, `500`)
```json
{
  "success": false,
  "message": "Human-readable error explanation.",
  "errors": {
    "field_name": ["Specific validation message"]
  }
}
```
*Note: In compliance with Slide 13, error responses never leak stack traces or internal server file paths.*

---

## 2. Authentication & Rate Limiting

Sensitive auth endpoints (`/register`, `/login`) are rate-limited via `throttle:login` (maximum 5 requests per minute per IP) to prevent brute-force attacks. Authenticated routes are protected with `throttle:api` (60 requests per minute).

### Demo Credentials for API Testing:
| Role | Email | Password | Allowed Capabilities |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password` | Global visibility, Carriers, Locations, Soft Deletion |
| **Logistics Operator** | `operator@cargotrace.com` | `password` | Shipments CRUD, Checkpoints, Status Transition, Exceptions |
| **Customer 1** | `customer@cargotrace.com` | `password` | View own shipments, Checkpoints, Map, Live Weather |
| **Customer 2** | `customer2@cargotrace.com` | `password` | Isolated to own shipments (receives 403 on Customer 1 data) |

---

## 3. Endpoints Reference

### 3.1. Authentication

#### `POST /api/register`
Register a new customer account.
- **Access:** Public (Throttled: 5 req/min)
- **Request Body:**
  ```json
  {
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+62-811-2233-4455"
  }
  ```
- **Response (`201 Created`):**
  ```json
  {
    "success": true,
    "message": "User registered successfully.",
    "data": {
      "user": {
        "id": 5,
        "name": "Budi Santoso",
        "email": "budi@example.com",
        "role": "CUSTOMER",
        "phone": "+62-811-2233-4455"
      },
      "token": "1|sanctum_token_hash...",
      "token_type": "Bearer"
    }
  }
  ```

#### `POST /api/login`
Authenticate credentials and issue a Sanctum Bearer token.
- **Access:** Public (Throttled: 5 req/min)
- **Request Body:**
  ```json
  {
    "email": "admin@cargotrace.com",
    "password": "password",
    "device_name": "postman-app"
  }
  ```
- **Response (`200 OK`):**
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
      "token": "2|sanctum_token_hash...",
      "token_type": "Bearer"
    }
  }
  ```

#### `GET /api/user`
Get profile of currently authenticated user.
- **Access:** Authenticated (`Bearer <token>`)
- **Response (`200 OK`):** Returns sanitized user record without password or remember token.

#### `POST /api/logout`
Revoke the bearer token currently being used.
- **Access:** Authenticated (`Bearer <token>`)
- **Response (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Logged out successfully."
  }
  ```

---

### 3.2. Shipments

#### `GET /api/shipments`
List shipments with server-side pagination and multi-filter.
- **Access:** Authenticated (Customer sees only own shipments; Operator/Admin sees all)
- **Query Parameters:**
  - `page` *(int)*: Current page (default: 1)
  - `per_page` *(int)*: Items per page (default: 15, max: 50)
  - `search` *(string)*: Tracking number or cargo type
  - `status` *(string)*: `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`
  - `carrier_id` *(int)*: Filter by carrier
  - `is_delayed` *(bool)*: `1` or `0`
  - `date_from`, `date_to` *(Y-m-d)*: Filter by expected departure range
- **Response (`200 OK`):**
  ```json
  {
    "success": true,
    "data": [ ... ],
    "meta": {
      "current_page": 1,
      "last_page": 3,
      "per_page": 15,
      "total": 35
    }
  }
  ```

#### `POST /api/shipments`
Create a new shipment with manifest items and initial tracking record.
- **Access:** Operator, Admin
- **Request Body:**
  ```json
  {
    "customer_id": 3,
    "carrier_id": 1,
    "origin_id": 1,
    "destination_id": 2,
    "delay_setting_id": 1,
    "cargo_type": "Semiconductor Electronics",
    "total_weight": 1400.00,
    "total_volume": 9.50,
    "expected_departure": "2026-11-20T08:00:00",
    "expected_arrival": "2026-11-28T18:00:00",
    "items": [
      {
        "item_name": "Processor Trays",
        "sku": "CPU-TR-01",
        "quantity": 500,
        "unit": "PIECES",
        "weight": 700.00,
        "volume": 4.50,
        "is_hazardous": false
      }
    ]
  }
  ```
- **Response (`201 Created`):** Returns created shipment with generated `shipment_number` (`CT-YYYY-XXXX`).

#### `GET /api/shipments/{id}`
Retrieve complete shipment details including manifest items, carrier, and locations.
- **Access:** Customer (own shipment only), Operator, Admin.
- **Response (`200 OK`):** Full shipment object.
- **Response (`403 Forbidden`):** If a customer tries to inspect another customer's shipment.

#### `POST /api/shipments/{id}/transition`
Advance shipment lifecycle state machine.
- **Access:** Operator, Admin
- **Allowed Flow:** `CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`.
- **Request Body:**
  ```json
  {
    "status": "IN_TRANSIT",
    "location_id": 1,
    "notes": "Cargo vessel departed origin container terminal."
  }
  ```
- **Response (`200 OK`):** Returns updated shipment status.
- **Response (`422 Unprocessable Content`):** If attempting to skip steps or rewind backward.

#### `PATCH /api/shipments/{id}/eta`
Recalculate dynamic ETA and evaluate group delay threshold breaches.
- **Access:** Operator, Admin
- **Request Body:**
  ```json
  {
    "estimated_arrival": "2026-11-29T20:00:00"
  }
  ```
- **Response (`200 OK`):** Recalculates `delay_duration_minutes`, `delay_severity` (`NONE`, `LOW`, `MEDIUM`, `HIGH`), and records transparent `delay_reason`.

#### `GET /api/shipments/{id}/map-data`
Get structured coordinates and bounding box for Leaflet.js map rendering (Slide 09).
- **Access:** Customer (own shipment), Operator, Admin.
- **Response (`200 OK`):** Returns origin, destination, checkpoints coordinates, and polyline array.

#### `GET /api/shipments/{id}/weather`
Get live environmental weather at current transit checkpoint and destination hub via Open-Meteo API (Slide 09).
- **Access:** Customer (own shipment), Operator, Admin.
- **Response (`200 OK`):** Real-time temperature, wind speed, weather code, and human description with graceful degradation.

#### `DELETE /api/shipments/{id}`
Soft-delete shipment.
- **Access:** Admin only.
- **Response (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Shipment soft-deleted successfully."
  }
  ```

---

### 3.3. Tracking Checkpoints

#### `GET /api/shipments/{id}/tracking`
Retrieve chronological append-only tracking checkpoints.
- **Access:** Customer (own shipment), Operator, Admin.

#### `POST /api/shipments/{id}/tracking`
Append an in-transit checkpoint record to the shipment stream.
- **Access:** Operator, Admin
- **Request Body:**
  ```json
  {
    "status": "IN_TRANSIT",
    "event_type": "CHECKPOINT",
    "location_name": "Sunda Strait Navigational Waypoint",
    "latitude": -5.9234000,
    "longitude": 105.8123000,
    "event_time": "2026-11-21T14:30:00",
    "description": "Vessel proceeding at 18 knots in clear weather.",
    "is_exception": false
  }
  ```
- **Response (`201 Created`):** Appended event record.

---

### 3.4. Operational Exceptions

#### `GET /api/shipments/{id}/exceptions`
List reported incidents for a shipment.
- **Access:** Customer (own shipment), Operator, Admin.

#### `POST /api/shipments/{id}/exceptions`
Report a logistics disruption across the 6 mandatory exception types.
- **Access:** Operator, Admin
- **Exception Types:** `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
- **Request Body:**
  ```json
  {
    "exception_type": "WEATHER_DELAY",
    "severity": "HIGH",
    "description": "Tropical storm warning forcing vessel to anchor.",
    "location_id": 2
  }
  ```
- **Response (`201 Created`):** Created exception in status `OPEN`.

#### `PATCH /api/exceptions/{id}`
Update exception resolution status (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`).
- **Access:** Operator, Admin
- **Request Body:**
  ```json
  {
    "status": "RESOLVED",
    "resolution_notes": "Storm cleared. Anchor weighed and vessel resumed normal passage."
  }
  ```
- **Response (`200 OK`):** Updated exception with resolver timestamp.

---

### 3.5. Dashboard & Notifications

#### `GET /api/dashboard/metrics`
Retrieve database-driven operational metrics and KPI distributions.
- **Access:** Customer (scoped to own volume), Operator/Admin (global).
- **Response (`200 OK`):** Total shipments, in transit, delivered, delayed, open exceptions, on-time rate, delay rate, status distribution, carrier distribution.

#### `GET /api/notifications`
List authenticated user's notifications.
- **Access:** Authenticated.

#### `PATCH /api/notifications/{id}/read`
Mark specific notification as read.
- **Access:** Authenticated.

#### `POST /api/notifications/mark-all-read`
Mark all unread notifications as read.
- **Access:** Authenticated.

---

### 3.6. Master Carriers & Locations

#### `GET /api/carriers`
List active carriers.

#### `POST /api/carriers`
Create a carrier (Admin only).

#### `GET /api/locations`
List active logistics locations/ports.

#### `POST /api/locations`
Create location with precision coordinates (Admin only).
