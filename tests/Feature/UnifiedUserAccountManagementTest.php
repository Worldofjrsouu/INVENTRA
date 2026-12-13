<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedUserAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name'     => 'Default User',
            'email'    => 'user' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ], $overrides));
    }

    public function test_admin_can_view_all_three_roles_in_unified_table_and_filter_them(): void
    {
        $admin = $this->createUser([
            'name'   => 'Alice Admin',
            'email'  => 'alice.admin@example.com',
            'role'   => 'admin',
            'status' => 'active',
        ]);
        $staff = $this->createUser([
            'name'   => 'Bob Staff',
            'email'  => 'bob.staff@example.com',
            'role'   => 'staff',
            'status' => 'active',
        ]);
        $procurement = $this->createUser([
            'name'   => 'Cara Procurement',
            'email'  => 'cara.procurement@example.com',
            'role'   => 'procurement',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.staff.index'));
        $response->assertOk()
            ->assertSee('User Account Management')
            ->assertSee('Alice Admin')
            ->assertSee('Bob Staff')
            ->assertSee('Cara Procurement')
            ->assertSee('Admin')
            ->assertSee('Inventory Staff')
            ->assertSee('Procurement Officer');

        // Filter by role
        $this->actingAs($admin)->get(route('admin.staff.index', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('alice.admin@example.com')
            ->assertDontSee('bob.staff@example.com')
            ->assertDontSee('cara.procurement@example.com');

        $this->actingAs($admin)->get(route('admin.staff.index', ['role' => 'procurement']))
            ->assertOk()
            ->assertSee('cara.procurement@example.com')
            ->assertDontSee('alice.admin@example.com')
            ->assertDontSee('bob.staff@example.com');

        // Filter by status
        $this->actingAs($admin)->get(route('admin.staff.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('cara.procurement@example.com')
            ->assertDontSee('alice.admin@example.com')
            ->assertDontSee('bob.staff@example.com');

        // Search by email
        $this->actingAs($admin)->get(route('admin.staff.index', ['search' => 'bob.staff']))
            ->assertOk()
            ->assertSee('bob.staff@example.com')
            ->assertDontSee('alice.admin@example.com')
            ->assertDontSee('cara.procurement@example.com');
    }

    public function test_admin_user_management_removes_create_account_and_login_exposes_sign_up(): void
    {
        $admin = $this->createUser([
            'name'     => 'Primary Admin',
            'email'    => 'primary.admin@example.com',
            'password' => Hash::make('AdminSecret123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        // Admin User Management no longer shows Create Account button or exposes /admin/staff/create
        $this->actingAs($admin)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertDontSee('Create Account');

        $this->actingAs($admin)->get('/admin/staff/create')->assertStatus(405);
        $this->actingAs($admin)->post('/admin/staff', [])->assertStatus(405);

        // Login page displays Sign In and Sign Up
        $this->post('/logout');
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign In')
            ->assertSee('Sign Up')
            ->assertSee(route('register'));
    }

    public function test_admin_can_edit_details_change_role_toggle_status_and_reset_password(): void
    {
        $admin = $this->createUser([
            'name'     => 'Primary Admin',
            'email'    => 'primary.admin@example.com',
            'password' => Hash::make('AdminSecret123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);
        $staff = $this->createUser([
            'name'       => 'John Doe',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'email'      => 'john.doe@example.com',
            'role'       => 'staff',
            'status'     => 'active',
        ]);

        // Edit page loads cleanly
        $this->actingAs($admin)->get(route('admin.staff.edit', $staff))
            ->assertOk()
            ->assertSee('Edit User Account')
            ->assertDontSee('Job Position');

        // Promoting Staff to Admin without current Admin password fails
        $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'email'      => 'john.doe@example.com',
            'role'       => 'admin',
            'status'     => 'active',
        ])->assertSessionHasErrors('admin_password');

        // Promoting Staff to Admin with current Admin password succeeds
        $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
            'first_name'     => 'Johnny',
            'last_name'      => 'Doe',
            'email'          => 'johnny.doe@example.com',
            'role'           => 'admin',
            'status'         => 'active',
            'admin_password' => 'AdminSecret123',
        ])->assertRedirect(route('admin.staff.index'));

        $staff->refresh();
        $this->assertSame('Johnny Doe', $staff->name);
        $this->assertSame('johnny.doe@example.com', $staff->email);
        $this->assertSame('admin', $staff->role);

        // Toggle status deactivates the second admin (primary admin still active)
        $this->actingAs($admin)->patch(route('admin.staff.toggle-status', $staff))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertSame('inactive', $staff->fresh()->status);

        // Reset password
        $this->actingAs($admin)->put(route('admin.staff.reset-password', $staff), [
            'password'              => 'ResetPass999',
            'password_confirmation' => 'ResetPass999',
        ])->assertRedirect(route('admin.staff.index'));

        $this->assertTrue(Hash::check('ResetPass999', $staff->fresh()->password));
    }

    public function test_last_active_admin_cannot_be_deactivated_or_demoted(): void
    {
        $soleAdmin = $this->createUser([
            'name'       => 'Sole Admin',
            'first_name' => 'Sole',
            'last_name'  => 'Admin',
            'email'      => 'sole.admin@example.com',
            'role'       => 'admin',
            'status'     => 'active',
        ]);

        // Cannot toggle status of the last active Admin
        $this->actingAs($soleAdmin)
            ->from(route('admin.staff.index'))
            ->patch(route('admin.staff.toggle-status', $soleAdmin))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasErrors('status');
        $this->assertSame('active', $soleAdmin->fresh()->status);

        // Cannot demote the last active Admin via update
        $this->actingAs($soleAdmin)
            ->put(route('admin.staff.update', $soleAdmin), [
                'first_name' => 'Sole',
                'last_name'  => 'Admin',
                'email'      => 'sole.admin@example.com',
                'role'       => 'staff',
                'status'     => 'active',
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame('admin', $soleAdmin->fresh()->role);

        // Cannot set status=inactive on the last active Admin via update
        $this->actingAs($soleAdmin)
            ->put(route('admin.staff.update', $soleAdmin), [
                'first_name' => 'Sole',
                'last_name'  => 'Admin',
                'email'      => 'sole.admin@example.com',
                'role'       => 'admin',
                'status'     => 'inactive',
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame('active', $soleAdmin->fresh()->status);
    }

    public function test_role_assignments_and_login_redirects_remain_correct_for_all_three_roles(): void
    {
        $admin = $this->createUser(['email' => 'a@example.com', 'role' => 'admin', 'status' => 'active']);
        $staff = $this->createUser(['email' => 's@example.com', 'role' => 'staff', 'status' => 'active']);
        $proc  = $this->createUser(['email' => 'p@example.com', 'role' => 'procurement', 'status' => 'active']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password123'])
            ->assertRedirect('/admin/dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => $staff->email, 'password' => 'password123'])
            ->assertRedirect('/staff/dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => $proc->email, 'password' => 'password123'])
            ->assertRedirect('/procurement/dashboard');
    }

    public function test_public_registration_blocks_staff_and_procurement_and_preserves_first_admin_bootstrap(): void
    {
        // With 0 Admins, GET /register shows First Admin Setup
        $this->get('/register')
            ->assertOk()
            ->assertSee('First Admin Setup:');

        // Public Staff registration creates an inactive Staff account
        $this->post('/register', [
            'account_type'          => 'staff',
            'first_name'            => 'Pending',
            'last_name'             => 'Staff',
            'email'                 => 'pending.staff@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email'  => 'pending.staff@example.com',
            'role'   => 'staff',
            'status' => 'inactive',
        ]);

        // Public Procurement registration creates an inactive Procurement account
        $this->post('/register', [
            'account_type'          => 'procurement',
            'first_name'            => 'Pending',
            'last_name'             => 'Proc',
            'email'                 => 'pending.proc@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email'  => 'pending.proc@example.com',
            'role'   => 'procurement',
            'status' => 'inactive',
        ]);

        // First Admin bootstrap succeeds without an authorization code
        $this->post('/register', [
            'account_type'          => 'admin',
            'first_name'            => 'Initial',
            'last_name'             => 'Owner',
            'email'                 => 'initial.owner@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email'  => 'initial.owner@example.com',
            'role'   => 'admin',
            'status' => 'active',
        ]);

        // Now GET /register shows 3-role public Sign Up and requires an auth code for Admin
        $this->get('/register')
            ->assertOk()
            ->assertSee('Staff')
            ->assertSee('Procurement')
            ->assertSee('Administrator')
            ->assertSee('admin_authorization_code');
    }

    public function test_unauthorized_users_cannot_access_user_account_management(): void
    {
        $admin = $this->createUser(['email' => 'auth.admin@example.com', 'role' => 'admin']);
        $staff = $this->createUser(['email' => 'auth.staff@example.com', 'role' => 'staff']);
        $proc  = $this->createUser(['email' => 'auth.proc@example.com', 'role' => 'procurement']);

        // Guest redirects to login
        $this->get(route('admin.staff.index'))->assertRedirect('/login');

        // Staff blocked
        $this->actingAs($staff)->get(route('admin.staff.index'))->assertRedirect(route('staff.dashboard'));

        // Procurement blocked
        $this->actingAs($proc)->get(route('admin.staff.index'))->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($proc)->patch(route('admin.staff.toggle-status', $admin))
            ->assertRedirect(route('procurement.dashboard'));
    }
}
