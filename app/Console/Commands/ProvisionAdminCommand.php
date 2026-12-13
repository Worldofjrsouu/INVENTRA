<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'inventra:provision-admin
                            {--name= : Full name of the Administrator}
                            {--email= : Unique email address}
                            {--password= : Password (min 8 characters; prompted interactively if omitted)}';

    protected $description = 'Securely provision an active INVENTRA Administrator account via CLI without hardcoded credentials.';

    public function handle(): int
    {
        $name     = trim((string) ($this->option('name') ?: $this->ask('Administrator full name')));
        $email    = strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email address'))));
        $password = (string) ($this->option('password') ?: $this->secret('Administrator password (min 8 characters)'));

        $validator = Validator::make([
            'name'     => $name,
            'email'    => $email,
            'password' => $password,
        ], [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $admin = User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->info("Administrator account provisioned successfully (ID #{$admin->id}, {$admin->email}).");

        return self::SUCCESS;
    }
}
