<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarrierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_carriers_list(): void
    {
        $admin = User::factory()->admin()->create();
        Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'service_type' => 'SEA_FREIGHT',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/carriers');
        $response->assertStatus(200);
        $response->assertSee('Maersk Line');
    }

    public function test_admin_can_create_carrier_via_web_and_api(): void
    {
        $admin = User::factory()->admin()->create();

        // Web Creation
        $response = $this->actingAs($admin)->post('/carriers', [
            'name' => 'Hapag-Lloyd',
            'code' => 'HLCU',
            'service_type' => 'SEA_FREIGHT',
            'contact_email' => 'info@hlag.com',
            'is_active' => 1,
        ]);

        $response->assertRedirect('/carriers');
        $this->assertDatabaseHas('carriers', ['code' => 'HLCU', 'name' => 'Hapag-Lloyd']);

        // API Creation
        $token = $admin->createToken('admin-token')->plainTextToken;
        $apiResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/carriers', [
                'name' => 'CMA CGM',
                'code' => 'CMDU',
                'service_type' => 'SEA_FREIGHT',
            ]);

        $apiResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => ['code' => 'CMDU'],
            ]);
    }

    public function test_non_admin_cannot_create_or_delete_carrier(): void
    {
        $customer = User::factory()->customer()->create();
        $operator = User::factory()->operator()->create();

        $carrier = Carrier::create([
            'name' => 'Mediterranean Shipping Co',
            'code' => 'MSCU',
            'service_type' => 'SEA_FREIGHT',
        ]);

        // Customer attempts create -> 403
        $this->actingAs($customer)->post('/carriers', [
            'name' => 'Illegal Carrier',
            'code' => 'ILLG',
            'service_type' => 'SEA_FREIGHT',
        ])->assertStatus(403);

        // Operator attempts create -> 403
        $this->actingAs($operator)->post('/carriers', [
            'name' => 'Illegal Carrier 2',
            'code' => 'ILL2',
            'service_type' => 'SEA_FREIGHT',
        ])->assertStatus(403);

        // Operator attempts delete -> 403
        $this->actingAs($operator)->delete("/carriers/{$carrier->id}")->assertStatus(403);
    }
}
