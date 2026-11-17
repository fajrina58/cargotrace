<?php

namespace Tests\Feature;

use App\Enums\DelaySeverity;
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
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtaAndExceptionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected DelaySetting $groupA;
    protected DelaySetting $groupB;
    protected DelaySetting $groupC;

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

        // Preset Delay Setting Groups (Slide 23)
        $this->groupA = DelaySetting::create([
            'group_name' => 'Group A',
            'delay_threshold_hours' => 12,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'is_active' => true,
            'description' => 'Group A: 12h threshold',
        ]);

        $this->groupB = DelaySetting::create([
            'group_name' => 'Group B',
            'delay_threshold_hours' => 18,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'is_active' => false,
            'description' => 'Group B: 18h threshold',
        ]);

        $this->groupC = DelaySetting::create([
            'group_name' => 'Group C',
            'delay_threshold_hours' => 24,
            'low_max_hours' => 6.00,
            'medium_max_hours' => 24.00,
            'is_active' => false,
            'description' => 'Group C: 24h threshold',
        ]);
    }

    private function createShipmentWithSchedule(
        User $customer,
        Carbon $departure,
        Carbon $expectedArrival,
        Carbon $estimatedArrival,
        ?DelaySetting $delaySetting = null
    ): Shipment {
        static $counter = 100;
        $num = (string) $counter++;

        return Shipment::create([
            'shipment_number' => "CTG-2026-{$num}",
            'customer_id' => $customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'delay_setting_id' => $delaySetting ? $delaySetting->id : $this->groupA->id,
            'cargo_type' => 'Industrial Equipment',
            'total_weight' => 2500.00,
            'total_volume' => 15.00,
            'expected_departure' => $departure,
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);
    }

    public function test_deterministic_delay_evaluation_on_time(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $eta = $base->copy()->addDays(4); // 1 day earlier

        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupA);

        $etaService = app(EtaService::class);
        $eval = $etaService->evaluateDelay($shipment);

        $this->assertFalse($eval['is_delayed']);
        $this->assertEquals(0, $eval['delay_duration_minutes']);
        $this->assertEquals(DelaySeverity::NONE, $eval['delay_severity']);
        $this->assertStringContainsString('On schedule', $eval['delay_reason']);
    }

    public function test_deterministic_delay_evaluation_low_severity(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $eta = $expected->copy()->addHours(4); // 4 hours late -> LOW (<= 6 hours)

        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupA);

        $etaService = app(EtaService::class);
        $eval = $etaService->evaluateDelay($shipment);

        $this->assertTrue($eval['is_delayed']);
        $this->assertEquals(240, $eval['delay_duration_minutes']);
        $this->assertEquals(DelaySeverity::LOW, $eval['delay_severity']);
    }

    public function test_deterministic_delay_evaluation_medium_severity_and_threshold_breach(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $eta = $expected->copy()->addHours(14); // 14 hours late -> MEDIUM (> 6h & <= 24h), exceeds Group A 12h threshold

        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupA);

        $etaService = app(EtaService::class);
        $eval = $etaService->evaluateDelay($shipment);

        $this->assertTrue($eval['is_delayed']);
        $this->assertEquals(840, $eval['delay_duration_minutes']);
        $this->assertEquals(DelaySeverity::MEDIUM, $eval['delay_severity']);
        $this->assertStringContainsString('exceeds the Group A threshold of 12h', $eval['delay_reason']);
    }

    public function test_deterministic_delay_evaluation_high_severity(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $eta = $expected->copy()->addHours(30); // 30 hours late -> HIGH (> 24 hours)

        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupA);

        $etaService = app(EtaService::class);
        $eval = $etaService->evaluateDelay($shipment);

        $this->assertTrue($eval['is_delayed']);
        $this->assertEquals(1800, $eval['delay_duration_minutes']);
        $this->assertEquals(DelaySeverity::HIGH, $eval['delay_severity']);
    }

    public function test_switching_group_scenario_changes_threshold_evaluation(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $eta = $expected->copy()->addHours(15); // 15 hours delay

        // Under Group A (12h): 15h breaches threshold
        $shipmentA = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupA);
        $evalA = app(EtaService::class)->evaluateDelay($shipmentA);
        $this->assertStringContainsString('exceeds the Group A threshold', $evalA['delay_reason']);

        // Under Group B (18h): 15h is within threshold
        $shipmentB = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $eta, $this->groupB);
        $evalB = app(EtaService::class)->evaluateDelay($shipmentB);
        $this->assertStringContainsString('within Group B threshold (18h)', $evalB['delay_reason']);
    }

    public function test_operator_can_update_eta_and_generates_customer_notification(): void
    {
        $base = Carbon::now()->startOfMinute();
        $expected = $base->copy()->addDays(5);
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $expected, $this->groupA);

        $newEta = $expected->copy()->addHours(10);

        $response = $this->actingAs($this->operator)->post(route('shipments.eta.update', $shipment), [
            'estimated_arrival' => $newEta->format('Y-m-d\TH:i'),
            'delay_setting_id' => $this->groupA->id,
            'reason' => 'Port congestion waiting for berth.',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $shipment->refresh();

        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals(DelaySeverity::MEDIUM, $shipment->delay_severity);
        $this->assertEquals(600, $shipment->delay_duration_minutes);

        // Assert customer delay warning notification was generated
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer1->id,
            'shipment_id' => $shipment->id,
            'type' => 'DELAY_WARNING',
        ]);
    }

    public function test_reporting_all_six_exception_types(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        $types = [
            ExceptionType::CUSTOMS_HOLD,
            ExceptionType::WEATHER_DELAY,
            ExceptionType::PORT_CONGESTION,
            ExceptionType::DAMAGED,
            ExceptionType::MISROUTED,
            ExceptionType::DOCUMENTATION_ISSUE,
        ];

        foreach ($types as $type) {
            $response = $this->actingAs($this->operator)->post(route('shipments.exceptions.store', $shipment), [
                'exception_type' => $type->value,
                'severity' => ExceptionSeverity::MEDIUM->value,
                'title' => "Incident for {$type->label()}",
                'description' => "Operational bottleneck observed during {$type->value}.",
                'location_name' => 'Transit Checkpoint',
            ]);

            $response->assertRedirect(route('shipments.show', $shipment));
            $this->assertDatabaseHas('shipment_exceptions', [
                'shipment_id' => $shipment->id,
                'exception_type' => $type->value,
                'status' => 'OPEN',
            ]);
        }

        $this->assertEquals(6, $shipment->exceptions()->count());
    }

    public function test_exception_lifecycle_open_investigating_resolved(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        // 1. Report OPEN exception
        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => ExceptionSeverity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'title' => 'Customs Random Audit Hold',
            'description' => 'Container selected for physical document inspection.',
            'detected_at' => now(),
        ]);

        // 2. OPEN -> INVESTIGATING
        $response1 = $this->actingAs($this->operator)->patch(route('exceptions.update', $exception), [
            'status' => ExceptionStatus::INVESTIGATING->value,
        ]);
        $response1->assertRedirect(route('shipments.show', $shipment));
        $this->assertEquals(ExceptionStatus::INVESTIGATING, $exception->fresh()->status);

        // 3. INVESTIGATING -> RESOLVED (requires resolution notes)
        $response2 = $this->actingAs($this->operator)->patch(route('exceptions.update', $exception), [
            'status' => ExceptionStatus::RESOLVED->value,
            'resolution_notes' => 'Customs paperwork cleared by licensed broker. Container released.',
        ]);
        $response2->assertRedirect(route('shipments.show', $shipment));
        $exception->refresh();

        $this->assertEquals(ExceptionStatus::RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertEquals($this->operator->id, $exception->resolved_by);
        $this->assertEquals('Customs paperwork cleared by licensed broker. Container released.', $exception->resolution_notes);

        // Assert customer resolution notification was generated
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer1->id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_RESOLVED',
        ]);
    }

    public function test_resolving_exception_without_notes_fails_validation(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::WEATHER_DELAY,
            'severity' => ExceptionSeverity::MEDIUM,
            'status' => ExceptionStatus::INVESTIGATING,
            'title' => 'Sea Storm Delay',
            'description' => 'Waves 5 meters high.',
            'detected_at' => now(),
        ]);

        $response = $this->actingAs($this->operator)->patch(route('exceptions.update', $exception), [
            'status' => ExceptionStatus::RESOLVED->value,
            'resolution_notes' => '', // Empty resolution notes
        ]);

        $response->assertSessionHasErrors(['resolution_notes']);
        $this->assertEquals(ExceptionStatus::INVESTIGATING, $exception->fresh()->status);
    }

    public function test_customer_isolation_on_api_exceptions(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => ExceptionSeverity::LOW,
            'status' => ExceptionStatus::OPEN,
            'title' => 'Customs Check',
            'description' => 'Checking manifests.',
            'detected_at' => now(),
        ]);

        // Customer 1 (owner) can view exceptions via API
        Sanctum::actingAs($this->customer1);
        $responseOwner = $this->getJson("/api/shipments/{$shipment->id}/exceptions");
        $responseOwner->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_exceptions', 1);

        // Customer 2 (not owner) is blocked (403 Forbidden)
        Sanctum::actingAs($this->customer2);
        $responseOther = $this->getJson("/api/shipments/{$shipment->id}/exceptions");
        $responseOther->assertStatus(403);
    }

    public function test_customer_cannot_report_or_resolve_exceptions(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => ExceptionType::DAMAGED,
            'severity' => ExceptionSeverity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'title' => 'Damage on crate #4',
            'description' => 'Water damage.',
            'detected_at' => now(),
        ]);

        // Customer cannot report exception
        $responseReport = $this->actingAs($this->customer1)->post(route('shipments.exceptions.store', $shipment), [
            'exception_type' => 'DAMAGED',
            'severity' => 'HIGH',
            'title' => 'Hacked title',
            'description' => 'Hacked desc',
        ]);
        $responseReport->assertStatus(403);

        // Customer cannot resolve exception
        $responseResolve = $this->actingAs($this->customer1)->patch(route('exceptions.update', $exception), [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Self resolved.',
        ]);
        $responseResolve->assertStatus(403);
    }

    public function test_api_operator_can_report_and_resolve_exception(): void
    {
        $base = Carbon::now();
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $base->copy()->addDays(5), $base->copy()->addDays(5));

        Sanctum::actingAs($this->operator);

        // 1. POST exception via API
        $responsePost = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'MEDIUM',
            'title' => 'Typhoon Etau Inbound',
            'description' => 'Captain ordered 12-hour safe anchorage.',
        ]);

        $responsePost->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.exception_type', 'WEATHER_DELAY');

        $exceptionId = $responsePost->json('data.id');

        // 2. PATCH exception to RESOLVED via API
        $responsePatch = $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Typhoon passed. Vessel resumed normal navigation at 16 knots.',
        ]);

        $responsePatch->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'RESOLVED')
            ->assertJsonPath('data.resolution_notes', 'Typhoon passed. Vessel resumed normal navigation at 16 knots.');
    }

    public function test_api_operator_can_update_eta(): void
    {
        $base = Carbon::now();
        $expected = $base->copy()->addDays(5);
        $shipment = $this->createShipmentWithSchedule($this->customer1, $base, $expected, $expected, $this->groupA);

        Sanctum::actingAs($this->operator);
        $response = $this->patchJson("/api/shipments/{$shipment->id}/eta", [
            'estimated_arrival' => $expected->copy()->addHours(16)->toISOString(),
            'delay_setting_id' => $this->groupB->id,
            'reason' => 'Vessel rerouted via alternate channel.',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_severity', 'MEDIUM')
            ->assertJsonPath('data.delay_duration_minutes', 960);
    }
}
