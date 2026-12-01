<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('services.admin_seed.password');
        $email = config('services.admin_seed.email');

        if (!is_string($password) || $password === '') {
            throw new \RuntimeException('ADMIN_SEED_PASSWORD must be set before running AdminUserSeeder.');
        }

        if (!is_string($email) || $email === '') {
            throw new \RuntimeException('ADMIN_SEED_EMAIL must be set before running AdminUserSeeder.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin',
                'phone' => '0987654321',
                'password' => Hash::make($password),
                'role' => 'admin',
            ],
        );
    }
}
