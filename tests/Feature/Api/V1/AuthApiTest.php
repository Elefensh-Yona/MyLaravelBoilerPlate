<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // Seed roles and permissions
    }

    /** @test */
    public function can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'roles',
                        'permissions'
                    ],
                    'token',
                    'token_type'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'token_type' => 'Bearer'
                ]
            ]);

        // Verify token was created
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Test Device'
        ]);
    }

    /** @test */
    public function cannot_login_with_invalid_credentials()
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('correct-password')
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
            'device_name' => 'Test Device'
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'The provided credentials are incorrect.'
            ]);
    }

    /** @test */
    public function can_register_new_user()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Test Device'
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user',
                    'token',
                    'token_type'
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Registration successful'
            ]);

        // Verify user was created
        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com'
        ]);

        // Verify default role was assigned
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertTrue($user->hasRole('Staff'));
    }

    /** @test */
    public function can_logout()
    {
        $user = User::factory()->create();
        $token = $user->createToken('Test Device');

        Sanctum::actingAs($user, ['*'], $token->accessToken);

        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout successful'
            ]);

        // Verify token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id
        ]);
    }

    /** @test */
    public function can_logout_from_all_devices()
    {
        $user = User::factory()->create();
        
        // Create multiple tokens
        $token1 = $user->createToken('Device 1');
        $token2 = $user->createToken('Device 2');
        $token3 = $user->createToken('Device 3');

        Sanctum::actingAs($user, ['*'], $token1->accessToken);

        $response = $this->postJson('/api/v1/auth/logout-all');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out from all devices successfully'
            ]);

        // Verify all tokens were deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id
        ]);
    }

    /** @test */
    public function can_refresh_token()
    {
        $user = User::factory()->create();
        $oldToken = $user->createToken('Test Device');

        Sanctum::actingAs($user, ['*'], $oldToken->accessToken);

        $response = $this->postJson('/api/v1/auth/refresh', [
            'device_name' => 'Refreshed Device'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type'
                ]
            ]);

        // Verify old token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $oldToken->accessToken->id
        ]);

        // Verify new token was created
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Refreshed Device'
        ]);
    }

    /** @test */
    public function can_get_user_tokens()
    {
        $user = User::factory()->create();
        
        $token1 = $user->createToken('Device 1');
        $token2 = $user->createToken('Device 2');

        Sanctum::actingAs($user, ['*'], $token1->accessToken);

        $response = $this->getJson('/api/v1/auth/tokens');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'created_at',
                        'last_used_at',
                        'is_current'
                    ]
                ]
            ]);
    }

    /** @test */
    public function can_revoke_specific_token()
    {
        $user = User::factory()->create();
        
        $token1 = $user->createToken('Device 1');
        $token2 = $user->createToken('Device 2');

        Sanctum::actingAs($user, ['*'], $token1->accessToken);

        $response = $this->deleteJson("/api/v1/auth/tokens/{$token2->accessToken->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Token revoked successfully'
            ]);

        // Verify specific token was deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token2->accessToken->id
        ]);

        // Verify current token still exists
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token1->accessToken->id
        ]);
    }

    /** @test */
    public function validates_login_request()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'invalid-email',
            'password' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    }

    /** @test */
    public function validates_registration_request()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'device_name']);
    }

    /** @test */
    public function prevents_duplicate_email_registration()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Test Device'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function requires_authentication_for_protected_auth_routes()
    {
        $response = $this->postJson('/api/v1/auth/logout');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/auth/tokens');
        $response->assertStatus(401);

        $response = $this->postJson('/api/v1/auth/refresh');
        $response->assertStatus(401);
    }
}