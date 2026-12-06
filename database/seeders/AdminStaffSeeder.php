<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminStaffSeeder extends Seeder
{
    public function run(): void
    {
        // Admin Account
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('admin12345'),
                'role' => 'admin',
            ]
        );

        // Staff Account
        User::updateOrCreate(
            ['email' => 'staff@gmail.com'],
            [
                'name' => 'System Staff',
                'password' => Hash::make('staff12345'),
                'role' => 'staff',
            ]
        );
    }
}