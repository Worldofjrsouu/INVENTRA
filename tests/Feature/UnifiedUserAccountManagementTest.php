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

    public function test_admin_can_create_staff_procurement_and_admin_accounts_through_unified_form(): void
    {
        $admin = $this->createUser([
            'name'     => 'Primary Admin',
            'email'    => 'primary.admin@example.com',
            'password' => Hash::make('AdminSecret123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        // Unified Create Account page has all 3 roles and no Job Position field
        $this->actingAs($admin)->get(route('admin.staff.create'))
            ->assertOk()
            ->assertSee('Create Account')
            ->assertSee('Inventory Staff')
            ->assertSee('Procurement Officer')
            ->assertSee('Admin')
            ->assertDontSee('Job Position');

        // 1. Create Inventory Staff
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name'            => 'Marco',
            'middle_name'           => 'L.',
            'last_name'             => 'Reyes',
            'name_suffix'           => 'Jr.',
            'email'                 => 'marco.staff@example.com',
            'role'                  => 'staff',
            'status'                => 'active',
            'password'              => 'StaffPass123',
            'password_confirmation' => 'StaffPass123',
        ])->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'email'       => 'marco.staff@example.com',
            'name'        => 'Marco L. Reyes Jr.',
            'first_name'  => 'Marco',
            'middle_name' => 'L.',
            'last_name'   => 'Reyes',
            'name_suffix' => 'Jr.',
            'role'        => 'staff',
            'status'      => 'active',
        ]);

        // 2. Create Procurement Officer
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name'            => 'Elena',
            'last_name'             => 'Cruz',
            'email'                 => 'elena.proc@example.com',
            'role'                  => 'procurement',
            'status'                => 'inactive',
            'password'              => 'ProcPass123',
            'password_confirmation' => 'ProcPass123',
        ])->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'email'  => 'elena.proc@example.com',
            'name'   => 'Elena Cruz',
            'role'   => 'procurement',
            'status' => 'inactive',
        ]);

        // 3. Creating Admin without valid current Admin password must fail
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name'            => 'Second',
            'last_name'             => 'Admin',
            'email'                 => 'second.admin@example.com',
            'role'                  => 'admin',
            'status'                => 'active',
            'admin_password'        => 'WrongPassword',
            'password'              => 'NewAdminPass123',
            'password_confirmation' => 'NewAdminPass123',
        ])->assertSessionHasErrors('admin_password');

        $this->assertDatabaseMissing('users', ['email' => 'second.admin@example.com']);

        // 4. Creating Admin with valid current Admin password succeeds
        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name'            => 'Second',
            'last_name'             => 'Admin',
            'email'                 => 'second.admin@example.com',
            'role'                  => 'admin',
            'status'                => 'active',
            'admin_password'        => 'AdminSecret123',
            'password'              => 'NewAdminPass123',
            'password_confirmation' => 'NewAdminPass123',
        ])->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'email'  => 'second.admin@example.com',
            'name'   => 'Second Admin',
            'role'   => 'admin',
            'status' => 'active',
        ]);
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

        // Public Staff registration is blocked even before an Admin exists
        $this->post('/register', [
            'account_type'          => 'staff',
            'first_name'            => 'Blocked',
            'last_name'             => 'Staff',
            'email'                 => 'blocked.staff@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('account_type');
        $this->assertDatabaseMissing('users', ['email' => 'blocked.staff@example.com']);

        // Public Procurement registration is blocked
        $this->post('/register', [
            'account_type'          => 'procurement',
            'first_name'            => 'Blocked',
            'last_name'             => 'Proc',
            'email'                 => 'blocked.proc@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('account_type');
        $this->assertDatabaseMissing('users', ['email' => 'blocked.proc@example.com']);

        // First Admin bootstrap succeeds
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

        // Now GET /register displays Public Registration Disabled
        $this->get('/register')
            ->assertOk()
            ->assertSee('Public Registration Disabled');
    }

    public function test_unauthorized_users_cannot_access_user_account_management_or_create_accounts(): void
    {
        $admin = $this->createUser(['email' => 'auth.admin@example.com', 'role' => 'admin']);
        $staff = $this->createUser(['email' => 'auth.staff@example.com', 'role' => 'staff']);
        $proc  = $this->createUser(['email' => 'auth.proc@example.com', 'role' => 'procurement']);

        // Guest redirects to login
        $this->get(route('admin.staff.index'))->assertRedirect('/login');
        $this->post(route('admin.staff.store'), [])->assertRedirect('/login');

        // Staff blocked
        $this->actingAs($staff)->get(route('admin.staff.index'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($staff)->post(route('admin.staff.store'), [
            'first_name'            => 'Rogue',
            'last_name'             => 'User',
            'email'                 => 'rogue@example.com',
            'role'                  => 'admin',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('staff.dashboard'));

        // Procurement blocked
        $this->actingAs($proc)->get(route('admin.staff.index'))->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($proc)->patch(route('admin.staff.toggle-status', $admin))
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertDatabaseMissing('users', ['email' => 'rogue@example.com']);
    }
}
