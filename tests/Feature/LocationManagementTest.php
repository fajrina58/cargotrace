<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_locations_list(): void
    {
        $admin = User::factory()->admin()->create();
        Location::create([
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

        $response = $this->actingAs($admin)->get('/locations');
        $response->assertStatus(200);
        $response->assertSee('Port of Tanjung Priok');
    }

    public function test_admin_can_create_location_via_web_and_api(): void
    {
        $admin = User::factory()->admin()->create();

        // Web Creation
        $response = $this->actingAs($admin)->post('/locations', [
            'name' => 'Port of Singapore',
            'code' => 'SGSIN',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'country_code' => 'SG',
            'latitude' => 1.2644000,
            'longitude' => 103.8222000,
        ]);

        $response->assertRedirect('/locations');
        $this->assertDatabaseHas('locations', ['code' => 'SGSIN']);

        // API Creation
        $token = $admin->createToken('admin-token')->plainTextToken;
        $apiResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/locations', [
                'name' => 'Port of Hamburg',
                'code' => 'DEHAM',
                'type' => 'PORT',
                'city' => 'Hamburg',
                'country' => 'Germany',
                'country_code' => 'DE',
                'latitude' => 53.5323000,
                'longitude' => 9.9834000,
            ]);

        $apiResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['code' => 'DEHAM'],
            ]);
    }

    public function test_invalid_coordinates_fail_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $token = $admin->createToken('admin-token')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/locations', [
                'name' => 'Invalid Coordinates Port',
                'code' => 'INVAL',
                'type' => 'PORT',
                'city' => 'City',
                'country' => 'Country',
                'country_code' => 'CC',
                'latitude' => 999.00, // Invalid: exceeds 90
                'longitude' => 100.00,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['latitude']);
    }

    public function test_non_admin_cannot_create_location(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)->post('/locations', [
            'name' => 'Illegal Port',
            'code' => 'ILLP',
            'type' => 'PORT',
            'city' => 'City',
            'country' => 'Country',
            'country_code' => 'CC',
            'latitude' => 10.0,
            'longitude' => 20.0,
        ]);

        $response->assertStatus(403);
    }
}
