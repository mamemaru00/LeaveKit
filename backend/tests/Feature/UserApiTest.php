<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_get_all_users()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonCount(2)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'annual_leave_days',
                    'carryover_days',
                    'remaining_days'
                ]
            ]);
    }

    public function test_employee_cannot_get_all_users()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($employee, 'sanctum')
            ->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_create_new_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $userData = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'role' => 'employee',
            'annual_leave_days' => 20,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'role',
                'annual_leave_days',
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'name' => 'Test User',
            'role' => 'employee',
            'annual_leave_days' => 20,
        ]);
    }

    public function test_employee_cannot_create_user()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $userData = [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'role' => 'employee',
            'annual_leave_days' => 20,
        ];

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/users', $userData);

        $response->assertStatus(403);
    }

    public function test_user_creation_validates_required_fields()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_creation_validates_email_uniqueness()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);

        $userData = [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'role' => 'employee',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/users', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_admin_can_get_specific_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]);
    }

    public function test_employee_can_get_own_user_data()
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($employee, 'sanctum')
            ->getJson("/api/users/{$employee->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $employee->id,
                'name' => $employee->name,
                'email' => $employee->email,
            ]);
    }

    public function test_employee_cannot_get_other_user_data()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($employee, 'sanctum')
            ->getJson("/api/users/{$otherUser->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_update_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $updateData = [
            'name' => 'Updated Name',
            'annual_leave_days' => 25,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$user->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'name' => 'Updated Name',
                'annual_leave_days' => 25,
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'annual_leave_days' => 25,
        ]);
    }

    public function test_admin_can_delete_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_employee_cannot_delete_user()
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($employee, 'sanctum')
            ->deleteJson("/api/users/{$otherUser->id}");

        $response->assertStatus(403);
    }
}