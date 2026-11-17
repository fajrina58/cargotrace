<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer;
    protected User $otherCustomer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Sec Admin',
            'email' => 'sec_admin@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN,
        ]);

        $this->customer = User::create([
            'name' => 'Sec Customer',
            'email' => 'sec_customer@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => UserRole::CUSTOMER,
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Sec Other Customer',
            'email' => 'sec_other@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => UserRole::CUSTOMER,
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Secure Logistics',
            'code' => 'SECLOG',
            'service_type' => 'SEA_FREIGHT',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'name' => 'Jakarta Hub',
            'code' => 'IDJKT-SEC',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'city' => 'Jakarta',
            'latitude' => -6.2088000,
            'longitude' => 106.8456000,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'name' => 'Singapore Hub',
            'code' => 'SGSIN-SEC',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'city' => 'Singapore',
            'latitude' => 1.3521000,
            'longitude' => 103.8198000,
            'is_active' => true,
        ]);
    }

    /**
     * Test standard HTTP security headers are present on responses (Slide 16).
     */
    public function test_security_headers_are_present_on_web_and_api_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        $apiResponse = $this->postJson('/api/login', [
            'email' => 'invalid@cargotrace.com',
            'password' => 'wrongpassword',
        ]);

        $apiResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $apiResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /**
     * Test API login rate limiting throttles excessive attempts (Slide 16).
     */
    public function test_api_login_rate_limiting_throttles_excessive_attempts(): void
    {
        RateLimiter::clear('login:127.0.0.1');

        // Limit is 5 per minute for login
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/login', [
                'email' => 'sec_customer@cargotrace.com',
                'password' => 'wrong-pass',
            ]);
            $response->assertStatus(401);
        }

        // 6th attempt should be throttled
        $throttledResponse = $this->postJson('/api/login', [
            'email' => 'sec_customer@cargotrace.com',
            'password' => 'wrong-pass',
        ]);

        $throttledResponse->assertStatus(429);
        $throttledResponse->assertJson([
            'success' => false,
            'message' => 'Too many requests. Please slow down.',
        ]);
    }

    /**
     * Test mass assignment protection strictly prevents role escalation during API registration (Slide 16).
     */
    public function test_api_mass_assignment_protection_prevents_role_escalation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Hacker User',
            'email' => 'hacker@cargotrace.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'ADMIN', // Attacker attempts to claim ADMIN privileges
        ]);

        $response->assertStatus(201);
        $this->assertEquals(UserRole::CUSTOMER->value, $response->json('data.user.role'));

        $createdUser = User::where('email', 'hacker@cargotrace.com')->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals(UserRole::CUSTOMER, $createdUser->role);
    }

    /**
     * Test sensitive fields (password hash, remember_token) are never leaked in API responses (Slide 13).
     */
    public function test_sensitive_fields_are_never_leaked_in_user_api_responses(): void
    {
        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user');

        $response->assertStatus(200);
        $response->assertJsonMissing(['password']);
        $response->assertJsonMissing(['remember_token']);
        $this->assertArrayNotHasKey('password', $response->json('data'));
    }

    /**
     * Test SQL injection payloads in shipment search/filter do not break or leak data (Slide 16).
     */
    public function test_sql_injection_payload_in_shipment_filter_is_safely_escaped(): void
    {
        Shipment::create([
            'shipment_number' => 'CT-SEC-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'total_weight' => 500,
            'total_volume' => 3.5,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        $token = $this->customer->createToken('test-token')->plainTextToken;

        // SQL injection attempt in search query
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/shipments?search='.urlencode("' OR '1'='1"));

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'data', 'meta' => ['current_page', 'total']]);

        // Second SQL injection attempt
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/shipments?status='.urlencode("'; DROP TABLE shipments; --"));

        $response2->assertStatus(200);
    }

    /**
     * Test XSS injection payload in tracking notes is safely escaped in web view (Slide 16).
     */
    public function test_xss_payload_in_tracking_notes_is_safely_escaped_in_blade(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-SEC-XSS',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Consumer Goods',
            'total_weight' => 100,
            'total_volume' => 1.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => ShipmentStatus::PICKED_UP,
        ]);

        $xssPayload = '<script>alert("malicious_xss_payload")</script>';

        $shipment->trackingEvents()->create([
            'event_type' => 'CHECKPOINT',
            'status' => ShipmentStatus::PICKED_UP->value,
            'location_id' => $this->origin->id,
            'location_name' => 'Jakarta Hub',
            'latitude' => $this->origin->latitude,
            'longitude' => $this->origin->longitude,
            'event_time' => now(),
            'description' => $xssPayload,
            'is_exception' => false,
            'created_by' => $this->customer->id,
        ]);

        $response = $this->actingAs($this->customer)->get(route('shipments.show', $shipment));

        $response->assertStatus(200);
        // Blade {{ $event->notes }} must escape HTML entities
        $response->assertDontSee($xssPayload, false);
        $response->assertSee(e($xssPayload), false);
    }

    /**
     * Test unauthenticated API requests return 401 without leaking stack trace (Slide 13).
     */
    public function test_unauthenticated_api_request_returns_401_without_stack_trace(): void
    {
        $response = $this->getJson('/api/shipments');

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'message' => 'Unauthenticated.',
        ]);
        $response->assertJsonMissing(['trace']);
        $response->assertJsonMissing(['file']);
        $response->assertJsonMissing(['line']);
    }

    /**
     * Test customer accessing another customer's shipment returns 403 without stack trace (Slide 13).
     */
    public function test_customer_isolation_returns_403_without_stack_trace(): void
    {
        $otherShipment = Shipment::create([
            'shipment_number' => 'CT-SEC-ISOLATE',
            'customer_id' => $this->otherCustomer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Valuable Cargo',
            'total_weight' => 200,
            'total_volume' => 2.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(4),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/shipments/{$otherShipment->id}");

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'Forbidden: You do not have permission to view this shipment.',
        ]);
        $response->assertJsonMissing(['trace']);
    }

    /**
     * Test non-existent API resource returns clean 404 without stack trace (Slide 13).
     */
    public function test_non_existent_api_resource_returns_404_without_stack_trace(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/shipments/999999');

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'message' => 'Resource not found.',
        ]);
        $response->assertJsonMissing(['trace']);
    }
}
