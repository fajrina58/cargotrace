<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test valid web login redirects to dashboard.
     */
    public function test_valid_web_login_authenticates_and_redirects(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'valid_user@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'valid_user@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test invalid web login fails authentication.
     */
    public function test_invalid_web_login_fails_and_keeps_user_as_guest(): void
    {
        User::factory()->customer()->create([
            'email' => 'valid_user@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'valid_user@example.com',
            'password' => 'wrong_password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Test unauthenticated access to protected web dashboard redirects to login.
     */
    public function test_unauthenticated_user_cannot_access_protected_pages(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $responseAdmin = $this->get('/admin/dashboard');
        $responseAdmin->assertRedirect('/login');
    }

    /**
     * Test role middleware blocks customer from accessing admin-only route (403 Forbidden).
     */
    public function test_role_middleware_blocks_customer_from_admin_route(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->actingAs($customer)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test role middleware blocks operator from accessing admin-only route.
     */
    public function test_role_middleware_blocks_operator_from_admin_route(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test admin can access admin dashboard.
     */
    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Administrator Dashboard');
    }

    /**
     * Test operator can access operator dashboard.
     */
    public function test_operator_can_access_operator_dashboard(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)->get('/operator/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Logistics Operator Dashboard');
    }

    /**
     * Test API registration creates user with customer role and returns token (201 Created).
     */
    public function test_api_registration_creates_customer_and_returns_token(): void
    {
        $payload = [
            'name' => 'API Customer',
            'email' => 'api_customer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'ADMIN', // Injection test: should be ignored
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User registered successfully.',
            ])
            ->assertJsonPath('data.user.role', 'CUSTOMER')
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'api_customer@example.com',
            'role' => 'CUSTOMER',
        ]);
    }

    /**
     * Test API login with valid credentials returns 200 and Sanctum token.
     */
    public function test_api_login_with_valid_credentials(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'api_login@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api_login@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login successful.',
            ])
            ->assertJsonPath('data.user.email', 'api_login@example.com')
            ->assertJsonStructure([
                'data' => ['user', 'token', 'token_type'],
            ]);
    }

    /**
     * Test API login with invalid credentials returns 401 Unauthorized.
     */
    public function test_api_login_with_invalid_credentials_returns_401(): void
    {
        User::factory()->customer()->create([
            'email' => 'api_login@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api_login@example.com',
            'password' => 'wrong_pass',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid email or password.',
            ]);
    }

    /**
     * Test unauthenticated API request to protected route returns 401 JSON.
     */
    public function test_unauthenticated_api_request_returns_401(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
            ]);
    }

    /**
     * Test authenticated API request with Sanctum token returns user profile (200 OK).
     */
    public function test_authenticated_api_user_profile(): void
    {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'role' => UserRole::CUSTOMER->value,
                ],
            ]);
    }

    /**
     * Test API logout revokes token (200 OK).
     */
    public function test_authenticated_api_logout_revokes_token(): void
    {
        $user = User::factory()->customer()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

