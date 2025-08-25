<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // Seed roles and permissions
    }

    /** @test */
    public function can_get_user_profile()
    {
        $user = User::factory()->create();
        $user->assignRole('Staff');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/users/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'email_verified',
                    'roles',
                    'permissions',
                    'created_at',
                    'updated_at'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ]
            ]);
    }

    /** @test */
    public function can_update_user_profile()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'Updated Name',
        ];

        $response = $this->putJson('/api/v1/users/profile', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'name' => 'Updated Name',
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);
    }

    /** @test */
    public function can_change_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('old-password')
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/users/change-password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);

        // Verify old password no longer works
        $this->assertFalse(
            password_verify('old-password', $user->fresh()->password)
        );

        // Verify new password works
        $this->assertTrue(
            password_verify('new-password', $user->fresh()->password)
        );
    }

    /** @test */
    public function cannot_change_password_with_wrong_current_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password')
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/users/change-password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Current password is incorrect'
            ]);
    }

    /** @test */
    public function can_get_user_permissions()
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/users/permissions');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'roles',
                    'permissions',
                    'is_super_admin',
                    'is_admin',
                    'is_staff'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_admin' => true,
                    'is_super_admin' => false,
                    'is_staff' => false,
                ]
            ]);
    }

    /** @test */
    public function admin_can_list_users()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        User::factory()->count(5)->create();

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
                'meta' => [
                    'pagination'
                ]
            ]);
    }

    /** @test */
    public function non_admin_cannot_list_users()
    {
        $user = User::factory()->create();
        $user->assignRole('Staff');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_can_create_user()
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        Sanctum::actingAs($admin);

        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => ['Staff']
        ];

        $response = $this->postJson('/api/v1/users', $userData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Resource created successfully'
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com'
        ]);
    }

    /** @test */
    public function requires_authentication_for_protected_routes()
    {
        $response = $this->getJson('/api/v1/users/profile');
        $response->assertStatus(401);

        $response = $this->putJson('/api/v1/users/profile');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/users');
        $response->assertStatus(401);
    }

    /** @test */
    public function validates_required_fields_for_profile_update()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/users/profile', [
            'email' => 'invalid-email'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function validates_password_requirements()
    {
        $user = User::factory()->create([
            'password' => bcrypt('old-password')
        ]);
        Sanctum::actingAs($user);

        // Test weak password
        $response = $this->postJson('/api/v1/users/change-password', [
            'current_password' => 'old-password',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // Test password confirmation mismatch
        $response = $this->postJson('/api/v1/users/change-password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }
}