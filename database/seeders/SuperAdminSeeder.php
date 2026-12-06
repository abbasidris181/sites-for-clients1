<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('seeding.admin.email');
        $password = config('seeding.admin.password');

        if (! is_string($email) || $email === '' || ! is_scalar($password) || (string) $password === '') {
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('seeding.admin.name'),
                'email_verified_at' => now(),
                'password' => Hash::make((string) $password),
                'role' => 'super_admin',
            ]
        );
    }
}
