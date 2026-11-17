<?php

namespace Tests\Feature;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Carrier $carrierA;
    protected Carrier $carrierB;
    protected Location $origin;
    protected Location $destination;
    protected DelaySetting $delaySetting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer1 = User::factory()->customer()->create(['email' => 'c1@example.com']);
        $this->customer2 = User::factory()->customer()->create(['email' => 'c2@example.com']);

        $this->carrierA = Carrier::create(['name' => 'Maersk', 'code' => 'MSK', 'service_type' => 'SEA_FREIGHT', 'is_active' => true]);
        $this->carrierB = Carrier::create(['name' => 'Hapag-Lloyd', 'code' => 'HLC', 'service_type' => 'SEA_FREIGHT', 'is_active' => true]);

        $this->origin = Location::create([
            'name' => 'Tanjung Priok',
            'code' => 'IDTPK',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.1023000,
            'longitude' => 106.8833000,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'name' => 'Rotterdam Port',
            'code' => 'NLRTM',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'latitude' => 51.9496000,
            'longitude' => 4.1453000,
            'is_active' => true,
        ]);

        $this->delaySetting = DelaySetting::create([
            'group_name' => 'Group A',
            'delay_threshold_hours' => 12,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'is_active' => true,
        ]);

        // Seed 3 shipments for customer1: 1 Delivered, 1 In Transit (Delayed), 1 Created
        $s1 = Shipment::create([
            'shipment_number' => 'CTG-2026-00001',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrierA->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Textile Goods',
            'total_weight' => 500.0,
            'total_volume' => 5.0,
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->subDays(2),
            'estimated_arrival' => now()->subDays(2),
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);

        $s2 = Shipment::create([
            'shipment_number' => 'CTG-2026-00002',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrierA->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Machinery Units',
            'total_weight' => 1200.0,
            'total_volume' => 10.0,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(3),
            'estimated_arrival' => now()->addDays(4),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_duration_minutes' => 1440, // 24 hours
            'delay_severity' => 'MEDIUM',
        ]);

        $s3 = Shipment::create([
            'shipment_number' => 'CTG-2026-00003',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrierB->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Consumer Electronics',
            'total_weight' => 300.0,
            'total_volume' => 2.0,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'estimated_arrival' => now()->addDays(5),
            'current_status' => ShipmentStatus::CREATED,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);

        // Seed 1 shipment for customer2: In Transit
        Shipment::create([
            'shipment_number' => 'CTG-2026-00004',
            'customer_id' => $this->customer2->id,
            'carrier_id' => $this->carrierB->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Supplies',
            'total_weight' => 100.0,
            'total_volume' => 1.0,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);

        // Seed 1 exception on s2 (customer 1)
        ShipmentException::create([
            'shipment_id' => $s2->id,
            'exception_type' => ExceptionType::PORT_CONGESTION,
            'severity' => ExceptionSeverity::MEDIUM,
            'status' => ExceptionStatus::OPEN,
            'title' => 'Waiting for Berth Space',
            'description' => 'Port has 48 hour backlog.',
            'detected_at' => now(),
        ]);
    }

    public function test_dashboard_service_computes_accurate_database_metrics(): void
    {
        $service = app(DashboardService::class);

        // Operator sees global metrics (4 total shipments across all users)
        $global = $service->getMetrics($this->operator);
        $this->assertEquals(4, $global['total_shipments']);
        $this->assertEquals(2, $global['in_transit']);
        $this->assertEquals(1, $global['delivered']);
        $this->assertEquals(1, $global['delayed']);
        $this->assertEquals(1, $global['open_exceptions']);
        $this->assertEquals(100.0, $global['on_time_delivery_rate']);
        $this->assertEquals(25.0, $global['delay_rate']); // 1 of 4 delayed
        $this->assertArrayHasKey('status_distribution', $global);
        $this->assertArrayHasKey('carrier_distribution', $global);

        // Customer 1 sees scoped metrics (3 shipments only)
        $scoped = $service->getMetrics($this->customer1);
        $this->assertEquals(3, $scoped['total_shipments']);
        $this->assertEquals(1, $scoped['in_transit']);
        $this->assertEquals(1, $scoped['delivered']);
        $this->assertEquals(1, $scoped['delayed']);
        $this->assertEquals(1, $scoped['open_exceptions']);
    }

    public function test_customer_isolation_on_api_dashboard_metrics(): void
    {
        Sanctum::actingAs($this->customer1);
        $response = $this->getJson('/api/dashboard/metrics');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_shipments', 3);

        Sanctum::actingAs($this->customer2);
        $response2 = $this->getJson('/api/dashboard/metrics');

        $response2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_shipments', 1);
    }

    public function test_multi_filter_search_and_sorting(): void
    {
        $this->actingAs($this->operator);

        // Filter by search keyword "Machinery"
        $respSearch = $this->get(route('shipments.index', ['search' => 'Machinery']));
        $respSearch->assertStatus(200);
        $respSearch->assertSee('CTG-2026-00002');
        $respSearch->assertDontSee('CTG-2026-00001');

        // Filter by status "DELIVERED"
        $respStatus = $this->get(route('shipments.index', ['status' => 'DELIVERED']));
        $respStatus->assertStatus(200);
        $respStatus->assertSee('CTG-2026-00001');
        $respStatus->assertDontSee('CTG-2026-00002');

        // Filter by carrier
        $respCarrier = $this->get(route('shipments.index', ['carrier_id' => $this->carrierB->id]));
        $respCarrier->assertStatus(200);
        $respCarrier->assertSee('CTG-2026-00003');
        $respCarrier->assertDontSee('CTG-2026-00001');

        // Filter by delay flag
        $respDelayed = $this->get(route('shipments.index', ['is_delayed' => '1']));
        $respDelayed->assertStatus(200);
        $respDelayed->assertSee('CTG-2026-00002');
        $respDelayed->assertDontSee('CTG-2026-00001');
    }

    public function test_notification_flow_and_mark_as_read(): void
    {
        $notif1 = Notification::create([
            'user_id' => $this->customer1->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Shipment Booked',
            'message' => 'Cargo space confirmed on vessel.',
            'is_read' => false,
        ]);

        $notif2 = Notification::create([
            'user_id' => $this->customer1->id,
            'type' => 'DELAY_WARNING',
            'title' => 'Delay Notice',
            'message' => 'Delay of 24 hours expected.',
            'is_read' => false,
        ]);

        // 1. Web list notifications
        $respWeb = $this->actingAs($this->customer1)->get(route('notifications.index'));
        $respWeb->assertStatus(200)
            ->assertSee('Shipment Booked')
            ->assertSee('Delay Notice');

        // 2. Mark single notification as read
        $this->actingAs($this->customer1)->patch(route('notifications.read', $notif1));
        $this->assertTrue($notif1->fresh()->is_read);
        $this->assertFalse($notif2->fresh()->is_read);

        // 3. Mark all as read
        $this->actingAs($this->customer1)->post(route('notifications.mark-all-read'));
        $this->assertTrue($notif2->fresh()->is_read);

        // 4. API list and actions
        Sanctum::actingAs($this->customer1);
        $respApi = $this->getJson('/api/notifications');
        $respApi->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_count', 0);
    }

    public function test_customer_cannot_mark_other_users_notification_as_read(): void
    {
        $notif = Notification::create([
            'user_id' => $this->customer1->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Private Alert',
            'message' => 'Confidential.',
            'is_read' => false,
        ]);

        // Customer 2 attempts to mark Customer 1's notification as read
        $response = $this->actingAs($this->customer2)->patch(route('notifications.read', $notif));
        $response->assertStatus(403);

        Sanctum::actingAs($this->customer2);
        $responseApi = $this->patchJson("/api/notifications/{$notif->id}/read");
        $responseApi->assertStatus(403);
    }
}
