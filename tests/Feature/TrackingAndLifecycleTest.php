<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected DelaySetting $delaySetting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer1 = User::factory()->customer()->create(['email' => 'customer1@example.com']);
        $this->customer2 = User::factory()->customer()->create(['email' => 'customer2@example.com']);

        $this->carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'service_type' => 'SEA_FREIGHT',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'name' => 'Port of Tanjung Priok',
            'code' => 'IDTPK',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.1022200,
            'longitude' => 106.8833300,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Singapore',
            'code' => 'SGSIN',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'latitude' => 1.2902700,
            'longitude' => 103.8519590,
            'is_active' => true,
        ]);

        $this->delaySetting = DelaySetting::create([
            'group_name' => 'Group A',
            'delay_threshold_hours' => 12,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'is_active' => true,
        ]);
    }

    private function createSampleShipment(User $customer, ShipmentStatus $status = ShipmentStatus::CREATED): Shipment
    {
        static $counter = 1;
        $num = str_pad((string) $counter++, 5, '0', STR_PAD_LEFT);

        return Shipment::create([
            'shipment_number' => "CTG-2026-{$num}",
            'customer_id' => $customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'delay_setting_id' => $this->delaySetting->id,
            'cargo_type' => 'Electronics',
            'total_weight' => 1500.00,
            'total_volume' => 12.50,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'estimated_arrival' => now()->addDays(5),
            'current_status' => $status,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);
    }

    public function test_sequential_lifecycle_transitions_succeed(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::CREATED);

        // 1. CREATED -> BOOKED
        $response = $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::BOOKED->value,
            'description' => 'Booking space confirmed.',
        ]);
        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertEquals(ShipmentStatus::BOOKED, $shipment->fresh()->current_status);

        // 2. BOOKED -> PICKED_UP (should populate actual_departure)
        $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::PICKED_UP->value,
            'description' => 'Cargo picked up from shipper.',
        ]);
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::PICKED_UP, $shipment->current_status);
        $this->assertNotNull($shipment->actual_departure);

        // 3. PICKED_UP -> IN_TRANSIT
        $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::IN_TRANSIT->value,
            'description' => 'Vessel departed origin port.',
        ]);
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->fresh()->current_status);

        // 4. IN_TRANSIT -> DELIVERED (should populate actual_arrival)
        $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::DELIVERED->value,
            'description' => 'Consignee received shipment.',
        ]);
        $shipment->refresh();
        $this->assertEquals(ShipmentStatus::DELIVERED, $shipment->current_status);
        $this->assertNotNull($shipment->actual_arrival);
    }

    public function test_invalid_skip_transition_is_rejected(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::CREATED);

        // CREATED directly to DELIVERED is invalid
        $response = $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::DELIVERED->value,
        ]);

        $response->assertSessionHasErrors(['status']);
        $this->assertEquals(ShipmentStatus::CREATED, $shipment->fresh()->current_status);
    }

    public function test_backward_transition_is_rejected(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        // IN_TRANSIT back to BOOKED is invalid
        $response = $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::BOOKED->value,
        ]);

        $response->assertSessionHasErrors(['status']);
        $this->assertEquals(ShipmentStatus::IN_TRANSIT, $shipment->fresh()->current_status);
    }

    public function test_terminal_delivered_status_cannot_be_transitioned(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::DELIVERED);

        $response = $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::CREATED->value,
        ]);

        $response->assertStatus(403);
        $this->assertEquals(ShipmentStatus::DELIVERED, $shipment->fresh()->current_status);
    }

    public function test_status_transition_creates_notification_and_append_only_event(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::CREATED);
        $initialEventsCount = TrackingEvent::where('shipment_id', $shipment->id)->count();

        $this->actingAs($this->operator)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::BOOKED->value,
            'description' => 'Carrier vessel space secured.',
        ]);

        // Assert append-only event was inserted
        $this->assertEquals($initialEventsCount + 1, TrackingEvent::where('shipment_id', $shipment->id)->count());

        $latestEvent = TrackingEvent::where('shipment_id', $shipment->id)->latest('id')->first();
        $this->assertEquals(ShipmentStatus::BOOKED->value, $latestEvent->status);
        $this->assertEquals($this->operator->id, $latestEvent->created_by);

        // Assert customer notification generated
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer1->id,
            'shipment_id' => $shipment->id,
            'type' => 'STATUS_UPDATE',
        ]);
    }

    public function test_customer_cannot_transition_status(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::CREATED);

        $response = $this->actingAs($this->customer1)->post(route('shipments.transition', $shipment), [
            'status' => ShipmentStatus::BOOKED->value,
        ]);

        $response->assertStatus(403);
    }

    public function test_operator_can_append_tracking_checkpoint_via_web(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        $response = $this->actingAs($this->operator)->post(route('shipments.tracking.store', $shipment), [
            'event_type' => 'WAYPOINT_PASS',
            'location_name' => 'Sunda Strait Checkpoint',
            'latitude' => -5.9234123,
            'longitude' => 105.7891234,
            'event_time' => now()->toDateTimeString(),
            'description' => 'Vessel sailing smoothly.',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'location_name' => 'Sunda Strait Checkpoint',
            'event_type' => 'WAYPOINT_PASS',
        ]);
    }

    public function test_exception_checkpoint_flag_triggers_incident_notification(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $shipment), [
            'event_type' => 'WEATHER_WAIT',
            'location_name' => 'South China Sea',
            'latitude' => 3.1234567,
            'longitude' => 107.1234567,
            'event_time' => now()->toDateTimeString(),
            'description' => 'Tropical cyclone warning, anchoring until storm passes.',
            'is_exception' => 1,
        ]);

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'is_exception' => true,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer1->id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_ALERT',
        ]);
    }

    public function test_api_customer_can_view_own_shipment_tracking_timeline(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'PORT_DEPARTURE',
            'status' => 'IN_TRANSIT',
            'location_name' => 'Jakarta Port',
            'latitude' => -6.10222,
            'longitude' => 106.88333,
            'event_time' => now()->subHours(5),
            'description' => 'Vessel departed.',
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);

        Sanctum::actingAs($this->customer1);
        $response = $this->getJson("/api/shipments/{$shipment->id}/tracking");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.shipment_number', $shipment->shipment_number)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'shipment_id',
                    'shipment_number',
                    'current_status',
                    'current_location',
                    'total_events',
                    'events',
                ],
            ]);
    }

    public function test_api_customer_cannot_view_another_customers_shipment_tracking(): void
    {
        $shipment = $this->createSampleShipment($this->customer1);

        Sanctum::actingAs($this->customer2); // Different customer
        $response = $this->getJson("/api/shipments/{$shipment->id}/tracking");

        $response->assertStatus(403);
    }

    public function test_api_operator_can_append_tracking_event(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        Sanctum::actingAs($this->operator);
        $response = $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'CUSTOMS_INSPECTION',
            'location_name' => 'Jurong Port Inspection Facility',
            'latitude' => 1.3001234,
            'longitude' => 103.7001234,
            'event_time' => now()->toDateTimeString(),
            'description' => 'Customs paperwork approved.',
            'is_exception' => false,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.location_name', 'Jurong Port Inspection Facility');
    }

    public function test_api_invalid_coordinates_fail_validation(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::IN_TRANSIT);

        Sanctum::actingAs($this->operator);
        $response = $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'CHECKPOINT',
            'location_name' => 'Invalid Position',
            'latitude' => 150.0, // Invalid latitude (> 90)
            'longitude' => 103.0,
            'event_time' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['latitude']);
    }

    public function test_api_operator_can_transition_status(): void
    {
        $shipment = $this->createSampleShipment($this->customer1, ShipmentStatus::CREATED);

        Sanctum::actingAs($this->operator);
        $response = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => ShipmentStatus::BOOKED->value,
            'description' => 'API status update to BOOKED.',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.current_status', ShipmentStatus::BOOKED->value);
    }
}
