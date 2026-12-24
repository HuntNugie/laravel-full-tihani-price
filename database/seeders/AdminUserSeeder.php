<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $envName = trim((string) env('ADMIN_NAME', ''));
        $envEmail = strtolower(trim((string) env('ADMIN_EMAIL', '')));
        $envPassword = trim((string) env('ADMIN_PASSWORD', ''));

        $name = $envName !== '' ? $envName : 'Admin Tihani';
        $email = $envEmail !== '' ? $envEmail : 'admin@tihani.local';
        $password = $envPassword !== '' ? $envPassword : 'TihaniAdmin#2026';

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ]
        );
    }
}
