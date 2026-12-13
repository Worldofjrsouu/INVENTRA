<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StructuredNameRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_staff_and_procurement_self_registration_creates_inactive_accounts_with_structured_names(): void
    {
        $staffResponse = $this->post('/register', [
            'account_type'          => 'staff',
            'first_name'            => 'Juan',
            'middle_name'           => 'Santos',
            'last_name'             => 'Dela Cruz',
            'name_suffix'           => 'Jr.',
            'email'                 => 'juan.staff@example.com',
            'role'                  => 'admin', // Tampered role must be ignored server-side
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $staffResponse->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email'       => 'juan.staff@example.com',
            'name'        => 'Juan Santos Dela Cruz Jr.',
            'first_name'  => 'Juan',
            'middle_name' => 'Santos',
            'last_name'   => 'Dela Cruz',
            'name_suffix' => 'Jr.',
            'role'        => 'staff',
            'status'      => 'inactive',
        ]);

        $procurementResponse = $this->post('/register', [
            'account_type'          => 'procurement',
            'first_name'            => 'Pedro',
            'last_name'             => 'Santos',
            'email'                 => 'pedro.proc@example.com',
            'role'                  => 'admin', // Tampered role must be ignored server-side
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $procurementResponse->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email'       => 'pedro.proc@example.com',
            'name'        => 'Pedro Santos',
            'first_name'  => 'Pedro',
            'last_name'   => 'Santos',
            'role'        => 'procurement',
            'status'      => 'inactive',
        ]);
    }

    public function test_admin_can_activate_publicly_registered_staff_with_structured_name_fields(): void
    {
        $admin = User::create([
            'name'     => 'System Admin',
            'email'    => 'sysadmin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->post('/register', [
            'account_type'          => 'staff',
            'first_name'            => 'Juan',
            'middle_name'           => 'Santos',
            'last_name'             => 'Dela Cruz',
            'name_suffix'           => 'Jr.',
            'email'                 => 'juan.activate@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $staff = User::where('email', 'juan.activate@example.com')->firstOrFail();
        $this->assertSame('inactive', $staff->status);

        $this->actingAs($admin)
            ->patch(route('admin.staff.toggle-status', $staff))
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'email'  => 'juan.activate@example.com',
            'status' => 'active',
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
