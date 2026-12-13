<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_does_not_create_accounts_without_explicit_env_credentials(): void
    {
        config([
            'inventra.seed.admin_email'          => null,
            'inventra.seed.admin_password'       => null,
            'inventra.seed.staff_email'          => null,
            'inventra.seed.staff_password'       => null,
            'inventra.seed.procurement_email'    => null,
            'inventra.seed.procurement_password' => null,
        ]);

        (new AdminStaffSeeder())->run();

        $this->assertSame(0, User::count());
    }

    public function test_repeated_seeding_never_overwrites_existing_passwords_or_status(): void
    {
        $existingAdmin = User::create([
            'name'     => 'Real Owner Admin',
            'email'    => 'owner@inventra.test',
            'password' => Hash::make('MyRealSecret#2026'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $originalHash = $existingAdmin->password;

        config([
            'inventra.seed.admin_name'     => 'Overwritten Name',
            'inventra.seed.admin_email'    => 'owner@inventra.test',
            'inventra.seed.admin_password' => 'DifferentSeedPass99',
            'inventra.seed.staff_name'     => 'Dev Staff',
            'inventra.seed.staff_email'    => 'devstaff@inventra.test',
            'inventra.seed.staff_password' => 'DevStaffPass99',
        ]);

        (new AdminStaffSeeder())->run();
        (new AdminStaffSeeder())->run();

        $existingAdmin->refresh();
        $this->assertSame($originalHash, $existingAdmin->password);
        $this->assertSame('Real Owner Admin', $existingAdmin->name);
        $this->assertTrue(Hash::check('MyRealSecret#2026', $existingAdmin->password));
        $this->assertFalse(Hash::check('DifferentSeedPass99', $existingAdmin->password));

        // New dev staff account created once
        $this->assertDatabaseHas('users', [
            'email'  => 'devstaff@inventra.test',
            'role'   => 'staff',
            'status' => 'active',
        ]);
        $this->assertSame(2, User::count());
    }

    public function test_seeder_refuses_to_provision_accounts_in_production_environment(): void
    {
        config([
            'inventra.seed.admin_email'    => 'prodadmin@inventra.test',
            'inventra.seed.admin_password' => 'ShouldNotBeUsed99',
            'inventra.seed.staff_email'    => 'prodstaff@inventra.test',
            'inventra.seed.staff_password' => 'ShouldNotBeUsed99',
        ]);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            (new AdminStaffSeeder())->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame(0, User::count());
    }

    public function test_provision_admin_artisan_command_creates_admin_safely(): void
    {
        $this->artisan('inventra:provision-admin', [
            '--name'     => 'Initial Owner',
            '--email'    => 'initial-owner@inventra.test',
            '--password' => 'StrongPass!2026',
        ])->assertExitCode(0);

        $admin = User::where('email', 'initial-owner@inventra.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('active', $admin->status);
        $this->assertTrue(Hash::check('StrongPass!2026', $admin->password));

        // Duplicate email must fail
        $this->artisan('inventra:provision-admin', [
            '--name'     => 'Duplicate Owner',
            '--email'    => 'initial-owner@inventra.test',
            '--password' => 'AnotherPass!2026',
        ])->assertExitCode(1);

        // Weak password must fail
        $this->artisan('inventra:provision-admin', [
            '--name'     => 'Weak Pass Owner',
            '--email'    => 'weak@inventra.test',
            '--password' => 'short',
        ])->assertExitCode(1);
    }

    public function test_untrusted_proxy_headers_are_ignored_when_trusted_proxies_is_not_configured(): void
    {
        // With TRUSTED_PROXIES unset in testing, spoofed X-Forwarded-For / X-Forwarded-Proto must not be trusted.
        $response = $this->withHeaders([
            'X-Forwarded-For'   => '203.0.113.99',
            'X-Forwarded-Proto' => 'https',
        ])->get('/login');

        $response->assertOk();
        $this->assertNotSame('203.0.113.99', request()->ip());
    }
}
