<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentManagementTest extends TestCase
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
            'latitude' => -6.1023,
            'longitude' => 106.8833,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Rotterdam',
            'code' => 'NLRTM',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'country_code' => 'NL',
            'latitude' => 51.9496,
            'longitude' => 4.1453,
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

    public function test_operator_can_create_shipment_with_items_and_initial_tracking(): void
    {
        $payload = [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'delay_setting_id' => $this->delaySetting->id,
            'cargo_type' => 'Textiles & Garments',
            'total_weight' => 2400.50,
            'total_volume' => 12.00,
            'expected_departure' => now()->addDays(1)->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(14)->format('Y-m-d H:i:s'),
            'items' => [
                [
                    'item_name' => 'Cotton Shirts Box A',
                    'quantity' => 100,
                    'weight' => 1200.00,
                    'volume' => 6.00,
                    'sku' => 'TSHIRT-01',
                    'hs_code' => '6109.10',
                ],
                [
                    'item_name' => 'Cotton Pants Box B',
                    'quantity' => 80,
                    'weight' => 1200.50,
                    'volume' => 6.00,
                    'sku' => 'PANTS-02',
                    'hs_code' => '6203.42',
                ],
            ],
        ];

        $response = $this->actingAs($this->operator)->post('/shipments', $payload);

        $shipment = Shipment::first();
        $this->assertNotNull($shipment);
        $response->assertRedirect("/shipments/{$shipment->id}");

        // Validate auto-generated shipment number format (CTG-YYYY-XXXXX)
        $this->assertMatchesRegularExpression('/^CTG-\d{4}-\d{5}$/', $shipment->shipment_number);
        $this->assertEquals(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertEquals(2, $shipment->items()->count());

        // Validate initial append-only tracking event was created
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'event_type' => 'CREATED',
            'created_by' => $this->operator->id,
        ]);

        // Validate initial audit log was recorded
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'action' => 'CREATE',
            'user_id' => $this->operator->id,
        ]);
    }

    public function test_customer_cannot_create_shipment(): void
    {
        $payload = [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Unauthorized Cargo',
            'total_weight' => 100,
            'total_volume' => 1,
            'expected_departure' => now()->addDays(1)->toDateTimeString(),
            'expected_arrival' => now()->addDays(5)->toDateTimeString(),
            'items' => [
                ['item_name' => 'Item', 'quantity' => 1, 'weight' => 100],
            ],
        ];

        $response = $this->actingAs($this->customer1)->post('/shipments', $payload);
        $response->assertStatus(403);
    }

    public function test_shipment_requires_different_origin_and_destination(): void
    {
        $payload = [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->origin->id, // Same location
            'cargo_type' => 'Invalid Route',
            'total_weight' => 100,
            'total_volume' => 1,
            'expected_departure' => now()->addDays(1)->toDateTimeString(),
            'expected_arrival' => now()->addDays(5)->toDateTimeString(),
            'items' => [
                ['item_name' => 'Item', 'quantity' => 1, 'weight' => 100],
            ],
        ];

        $response = $this->actingAs($this->operator)->post('/shipments', $payload);
        $response->assertSessionHasErrors(['destination_id']);
    }

    public function test_customer_isolation_customer_cannot_view_another_customers_shipment(): void
    {
        // Shipment owned by Customer 1
        $shipment1 = Shipment::create([
            'shipment_number' => 'CTG-2026-11111',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'total_weight' => 500,
            'total_volume' => 2,
            'expected_departure' => now()->addDays(1),
            'expected_arrival' => now()->addDays(7),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        // Customer 1 can view own shipment
        $response1 = $this->actingAs($this->customer1)->get("/shipments/{$shipment1->id}");
        $response1->assertStatus(200);

        // Customer 2 attempts to view Customer 1's shipment -> 403 Forbidden
        $response2 = $this->actingAs($this->customer2)->get("/shipments/{$shipment1->id}");
        $response2->assertStatus(403);

        // Customer 2 index list should NOT show Customer 1's shipment
        $responseIndex = $this->actingAs($this->customer2)->get('/shipments');
        $responseIndex->assertStatus(200);
        $responseIndex->assertDontSee('CTG-2026-11111');
    }

    public function test_admin_can_soft_delete_shipment_operator_and_customer_cannot(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CTG-2026-22222',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Perishables',
            'total_weight' => 300,
            'total_volume' => 1.5,
            'expected_departure' => now()->addDays(1),
            'expected_arrival' => now()->addDays(4),
            'current_status' => ShipmentStatus::CREATED,
        ]);

        // Operator attempts delete -> 403
        $this->actingAs($this->operator)->delete("/shipments/{$shipment->id}")->assertStatus(403);

        // Customer attempts delete -> 403
        $this->actingAs($this->customer1)->delete("/shipments/{$shipment->id}")->assertStatus(403);

        // Admin can delete -> soft delete
        $response = $this->actingAs($this->admin)->delete("/shipments/{$shipment->id}");
        $response->assertRedirect('/shipments');

        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);
    }

    public function test_api_shipments_crud_and_scoping(): void
    {
        // 1. API Create by Operator
        Sanctum::actingAs($this->operator);
        $createResponse = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Supplies',
            'total_weight' => 850.00,
            'total_volume' => 5.20,
            'expected_departure' => now()->addDays(1)->toDateTimeString(),
            'expected_arrival' => now()->addDays(8)->toDateTimeString(),
            'items' => [
                ['item_name' => 'Vaccine Coolers', 'quantity' => 50, 'weight' => 850.00],
            ],
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cargo_type', 'Medical Supplies');

        $shipmentId = $createResponse->json('data.id');

        // 2. Customer 1 can view own shipment via API
        Sanctum::actingAs($this->customer1);
        $viewResponse1 = $this->getJson("/api/shipments/{$shipmentId}");
        $viewResponse1->assertStatus(200)
            ->assertJsonPath('data.id', $shipmentId);

        // 3. Customer 2 gets 403 Forbidden via API (isolated)
        Sanctum::actingAs($this->customer2);
        $viewResponse2 = $this->getJson("/api/shipments/{$shipmentId}");
        $viewResponse2->assertStatus(403)
            ->assertJsonPath('success', false);

        // 4. Operator can update via API
        Sanctum::actingAs($this->operator);
        $updateResponse = $this->putJson("/api/shipments/{$shipmentId}", [
            'cargo_type' => 'Medical Supplies (Priority)',
            'total_weight' => 870.00,
            'total_volume' => 5.20,
        ]);
        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.cargo_type', 'Medical Supplies (Priority)');

        // 5. Admin can soft-delete via API
        Sanctum::actingAs($this->admin);
        $deleteResponse = $this->deleteJson("/api/shipments/{$shipmentId}");
        $deleteResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('shipments', ['id' => $shipmentId]);
    }
}
