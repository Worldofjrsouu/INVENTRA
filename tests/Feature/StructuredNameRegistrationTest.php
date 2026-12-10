<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StructuredNameRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_staff_and_procurement_self_registration_is_blocked(): void
    {
        $staffResponse = $this->post('/register', [
            'account_type'          => 'staff',
            'first_name'            => 'Juan',
            'middle_name'           => 'Santos',
            'last_name'             => 'Dela Cruz',
            'name_suffix'           => 'Jr.',
            'email'                 => 'juan.staff@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $staffResponse->assertSessionHasErrors('account_type');
        $this->assertDatabaseMissing('users', ['email' => 'juan.staff@example.com']);

        $procurementResponse = $this->post('/register', [
            'account_type'          => 'procurement',
            'first_name'            => 'Pedro',
            'last_name'             => 'Santos',
            'email'                 => 'pedro.proc@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $procurementResponse->assertSessionHasErrors('account_type');
        $this->assertDatabaseMissing('users', ['email' => 'pedro.proc@example.com']);
    }

    public function test_admin_can_create_staff_with_structured_name_fields(): void
    {
        $admin = User::create([
            'name'     => 'System Admin',
            'email'    => 'sysadmin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name'            => 'Juan',
            'middle_name'           => 'Santos',
            'last_name'             => 'Dela Cruz',
            'name_suffix'           => 'Jr.',
            'email'                 => 'juan.staff@example.com',
            'role'                  => 'staff',
            'status'                => 'active',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', [
            'email'       => 'juan.staff@example.com',
            'name'        => 'Juan Santos Dela Cruz Jr.',
            'first_name'  => 'Juan',
            'middle_name' => 'Santos',
            'last_name'   => 'Dela Cruz',
            'name_suffix' => 'Jr.',
            'role'        => 'staff',
            'status'      => 'active',
        ]);
    }

    public function test_admin_can_register_with_required_name_fields_only(): void
    {
        $response = $this->post('/register', [
            'account_type'          => 'admin',
            'first_name'            => 'Maria',
            'last_name'             => 'Reyes',
            'email'                 => 'maria.admin@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email'       => 'maria.admin@example.com',
            'name'        => 'Maria Reyes',
            'first_name'  => 'Maria',
            'middle_name' => null,
            'last_name'   => 'Reyes',
            'name_suffix' => null,
            'role'        => 'admin',
            'status'      => 'active',
        ]);
    }

    public function test_existing_user_without_structured_name_fields_can_still_login(): void
    {
        $user = User::create([
            'name'     => 'Legacy Admin',
            'email'    => 'legacy@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $response = $this->post('/login', [
            'email'    => 'legacy@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
