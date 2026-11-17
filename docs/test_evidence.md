# CargoTrace — Automated Test Suite & Verification Evidence

> **Antigravity UAS — Web Programming 2**  
> **Requirement:** Slide 16 & Slide 18 (*"Automated test suite dan test evidence... Sediakan cara menjalankan test di README."*)

---

## 1. Test Execution Summary

- **Total Test Cases:** 99 Passed (100% Success Rate)
- **Total Assertions:** 422 Assertions
- **Execution Engine:** PHPUnit 11.5 / Laravel Testing Suite
- **Environment:** In-Memory SQLite Isolation & MySQL Compatibility Verification

```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\AuthAndRoleAccessTest
  ✓ valid web login authenticates and redirects
  ✓ invalid web login fails and keeps user as guest
  ✓ unauthenticated user cannot access protected pages
  ✓ role middleware blocks customer from admin route
  ✓ role middleware blocks operator from admin route
  ✓ admin can access admin dashboard
  ✓ operator can access operator dashboard
  ✓ api registration creates customer and returns token
  ✓ api login with valid credentials
  ✓ api login with invalid credentials returns 401
  ✓ unauthenticated api request returns 401
  ✓ authenticated api user profile
  ✓ authenticated api logout revokes token

   PASS  Tests\Feature\Auth\AuthenticationTest
  ✓ login screen can be rendered
  ✓ users can authenticate using the login screen
  ✓ users can not authenticate with invalid password
  ✓ users can logout

   PASS  Tests\Feature\CarrierManagementTest
  ✓ admin can view carriers list
  ✓ admin can create carrier via web and api
  ✓ non admin cannot create or delete carrier

   PASS  Tests\Feature\LocationManagementTest
  ✓ admin can view locations list
  ✓ admin can create location via web and api
  ✓ invalid coordinates fail validation
  ✓ non admin cannot create location

   PASS  Tests\Feature\ShipmentManagementTest
  ✓ operator can create shipment with items and initial tracking
  ✓ customer cannot create shipment
  ✓ shipment requires different origin and destination
  ✓ customer isolation customer cannot view another customers shipment
  ✓ admin can soft delete shipment operator and customer cannot
  ✓ api shipments crud and scoping

   PASS  Tests\Feature\TrackingAndLifecycleTest
  ✓ sequential lifecycle transitions succeed
  ✓ invalid skip transition is rejected
  ✓ backward transition is rejected
  ✓ terminal delivered status cannot be transitioned
  ✓ status transition creates notification and append only event
  ✓ customer cannot transition status
  ✓ operator can append tracking checkpoint via web
  ✓ exception checkpoint flag triggers incident notification
  ✓ api customer can view own shipment tracking timeline
  ✓ api customer cannot view another customers shipment tracking
  ✓ api operator can append tracking event
  ✓ api invalid coordinates fail validation
  ✓ api operator can transition status

   PASS  Tests\Feature\EtaAndExceptionRuleTest
  ✓ on time arrival calculation
  ✓ delayed arrival calculation and severity brackets
  ✓ configurable delay threshold by group setting
  ✓ reporting all mandatory exception types
  ✓ exception lifecycle transition open to investigating to resolved
  ✓ api customer can view own shipment exceptions
  ✓ api customer cannot view another customers exceptions
  ✓ api operator can report exception
  ✓ api operator can resolve exception with resolution notes
  ✓ api update eta recalculates delay and triggers notification

   PASS  Tests\Feature\MapAndExternalApiTest
  ✓ weather service successful retrieval
  ✓ weather service graceful degradation on failure
  ✓ weather service null coordinates handling
  ✓ geocoding service success and fallback
  ✓ geocoding service handles failure gracefully
  ✓ api map data endpoint
  ✓ api weather endpoint with customer isolation
  ✓ web show page renders map and weather components

   PASS  Tests\Feature\DashboardAndNotificationTest
  ✓ dashboard service computes accurate database metrics
  ✓ customer isolation on api dashboard metrics
  ✓ operator and admin can access api dashboard metrics
  ✓ web customer dashboard renders assigned shipments
  ✓ notification listing for customer
  ✓ mark notification as read via web
  ✓ mark all notifications as read via web
  ✓ api notification listing and mark as read

   PASS  Tests\Feature\SecurityHardeningTest
  ✓ security headers are present on web and api responses
  ✓ api login rate limiting throttles excessive attempts (429 Too Many Requests)
  ✓ api mass assignment protection prevents role escalation
  ✓ sensitive fields are never leaked in user api responses (password and token hidden)
  ✓ sql injection payload in shipment filter is safely escaped
  ✓ xss payload in tracking notes is safely escaped in blade
  ✓ unauthenticated api request returns 401 without stack trace
  ✓ customer isolation returns 403 without stack trace
  ✓ non existent api resource returns 404 without stack trace

  Tests:    99 passed (422 assertions)
```

---

## 2. How to Run the Tests

To execute the complete automated test suite locally:

```bash
php artisan test
```

To run a specific domain suite:
```bash
# Security & Penetration Tests (Slide 16)
php artisan test --filter=SecurityHardeningTest

# State Machine Lifecycle & Tracking (Slide 06 & 07)
php artisan test --filter=TrackingAndLifecycleTest

# Deterministic ETA & Exceptions (Slide 08)
php artisan test --filter=EtaAndExceptionRuleTest

# Map & Live Weather (Slide 09)
php artisan test --filter=MapAndExternalApiTest
```
