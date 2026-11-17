<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\External\GeocodingService;
use App\Services\External\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MapAndExternalApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected DelaySetting $delaySetting;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
        $this->customer1 = User::factory()->customer()->create(['email' => 'cust1@example.com']);
        $this->customer2 = User::factory()->customer()->create(['email' => 'cust2@example.com']);

        $this->carrier = Carrier::create([
            'name' => 'ONE Ocean Network',
            'code' => 'ONEY',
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
            'latitude' => -6.1023000,
            'longitude' => 106.8833000,
            'is_active' => true,
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Rotterdam',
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

        $this->shipment = Shipment::create([
            'shipment_number' => 'CTG-2026-MAP01',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'delay_setting_id' => $this->delaySetting->id,
            'cargo_type' => 'Electronic Parts',
            'total_weight' => 1200.00,
            'total_volume' => 8.50,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(10),
            'estimated_arrival' => now()->addDays(10),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'delay_duration_minutes' => 0,
            'delay_severity' => 'NONE',
        ]);

        TrackingEvent::create([
            'shipment_id' => $this->shipment->id,
            'event_type' => 'WAYPOINT_PASS',
            'status' => 'IN_TRANSIT',
            'location_name' => 'Malacca Strait Checkpoint',
            'latitude' => 2.1896000,
            'longitude' => 102.2501000,
            'event_time' => now()->subDay(),
            'description' => 'Vessel navigating Malacca Strait lane.',
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);
    }

    public function test_weather_service_successful_retrieval(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 28.4,
                    'relative_humidity_2m' => 78,
                    'weather_code' => 1,
                    'wind_speed_10m' => 15.5,
                ],
            ], 200),
        ]);

        $weatherService = app(WeatherService::class);
        $result = $weatherService->getWeatherForCoordinates(-6.1023, 106.8833);

        $this->assertEquals('available', $result['status']);
        $this->assertEquals(28.4, $result['temperature_celsius']);
        $this->assertEquals(78, $result['humidity_percent']);
        $this->assertEquals(15.5, $result['wind_speed_kmh']);
        $this->assertEquals('Mainly clear', $result['condition']);
        $this->assertFalse($result['is_severe_weather']);
        $this->assertStringContainsString('environmental context only', $result['disclaimer']);
    }

    public function test_weather_service_graceful_degradation_on_failure(): void
    {
        // Simulate remote API failure / 500 error
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response(null, 500),
        ]);

        $weatherService = app(WeatherService::class);
        $result = $weatherService->getWeatherForCoordinates(-6.1023, 106.8833);

        // Does not throw an exception; returns fallback object safely
        $this->assertEquals('unavailable', $result['status']);
        $this->assertNull($result['temperature_celsius']);
        $this->assertStringContainsString('unavailable', $result['condition']);
        $this->assertStringContainsString('environmental context only', $result['disclaimer']);
    }

    public function test_weather_service_null_coordinates_handling(): void
    {
        $weatherService = app(WeatherService::class);
        $result = $weatherService->getWeatherForCoordinates(null, null);

        $this->assertEquals('unavailable', $result['status']);
    }

    public function test_geocoding_service_success_and_fallback(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'lat' => '-6.1023',
                    'lon' => '106.8833',
                    'display_name' => 'Port of Tanjung Priok, Jakarta, Indonesia',
                ],
            ], 200),
        ]);

        $geocoding = app(GeocodingService::class);
        $result = $geocoding->geocode('Tanjung Priok');

        $this->assertNotNull($result);
        $this->assertEquals(-6.1023, $result['latitude']);
        $this->assertEquals(106.8833, $result['longitude']);
        $this->assertStringContainsString('OpenStreetMap', $result['attribution']);
    }

    public function test_geocoding_service_handles_failure_gracefully(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response(null, 500),
        ]);

        $geocoding = app(GeocodingService::class);
        $result = $geocoding->geocode('Invalid Location');

        $this->assertNull($result);
    }

    public function test_api_map_data_endpoint(): void
    {
        Sanctum::actingAs($this->customer1);
        $response = $this->getJson("/api/shipments/{$this->shipment->id}/map-data");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.shipment_number', 'CTG-2026-MAP01')
            ->assertJsonPath('data.origin.name', 'Port of Tanjung Priok')
            ->assertJsonPath('data.destination.name', 'Port of Rotterdam')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'shipment_id',
                    'shipment_number',
                    'origin',
                    'destination',
                    'checkpoints',
                    'route_coordinates',
                    'tile_layer' => [
                        'url',
                        'attribution',
                    ],
                ],
            ]);
    }

    public function test_api_weather_endpoint_with_customer_isolation(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 29.0,
                    'relative_humidity_2m' => 80,
                    'weather_code' => 0,
                    'wind_speed_10m' => 12.0,
                ],
            ], 200),
        ]);

        // Customer 1 (owner) can access weather
        Sanctum::actingAs($this->customer1);
        $responseOwner = $this->getJson("/api/shipments/{$this->shipment->id}/weather");
        $responseOwner->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'shipment_id',
                    'shipment_number',
                    'weather' => [
                        'current_location',
                        'destination_location',
                    ],
                ],
            ]);

        // Customer 2 (not owner) is forbidden (403)
        Sanctum::actingAs($this->customer2);
        $responseOther = $this->getJson("/api/shipments/{$this->shipment->id}/weather");
        $responseOther->assertStatus(403);
    }

    public function test_web_show_page_renders_map_and_weather_components(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 70,
                    'weather_code' => 0,
                    'wind_speed_10m' => 10.0,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->customer1)->get(route('shipments.show', $this->shipment));

        $response->assertStatus(200);
        $response->assertSee('cargotrace-map');
        $response->assertSee('OpenStreetMap');
        $response->assertSee('Environmental Conditions (Slide 09)');
        $response->assertSee('not an AI delay prediction');
    }
}
