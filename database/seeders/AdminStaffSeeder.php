<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminStaffSeeder extends Seeder
{
    /**
     * Provision development-only accounts from explicit environment configuration.
     *
     * Security guarantees:
     * - Never runs in production environments.
     * - Never embeds hardcoded passwords in source control.
     * - Uses firstOrCreate() so existing user passwords and profiles are never reset.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('AdminStaffSeeder is disabled in production. Use "php artisan inventra:provision-admin" for secure Admin provisioning.');
            return;
        }

        $accounts = [
            [
                'email'    => config('inventra.seed.admin_email'),
                'password' => config('inventra.seed.admin_password'),
                'name'     => config('inventra.seed.admin_name', 'System Admin'),
                'role'     => 'admin',
            ],
            [
                'email'    => config('inventra.seed.staff_email'),
                'password' => config('inventra.seed.staff_password'),
                'name'     => config('inventra.seed.staff_name', 'System Staff'),
                'role'     => 'staff',
            ],
            [
                'email'    => config('inventra.seed.procurement_email'),
                'password' => config('inventra.seed.procurement_password'),
                'name'     => config('inventra.seed.procurement_name', 'Procurement Officer'),
                'role'     => 'procurement',
            ],
        ];

        foreach ($accounts as $account) {
            $email    = is_string($account['email']) ? trim($account['email']) : '';
            $password = is_string($account['password']) ? $account['password'] : '';

            if ($email === '' || $password === '') {
                continue;
            }

            User::firstOrCreate(
                ['email' => strtolower($email)],
                [
                    'name'     => trim((string) $account['name']) ?: ucfirst($account['role']),
                    'password' => Hash::make($password),
                    'role'     => $account['role'],
                    'status'   => 'active',
                ]
            );
        }
    }
}
