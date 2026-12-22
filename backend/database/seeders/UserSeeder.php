<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo accounts, in the same id order as frontend/src/mocks/users.js. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Admin User', 'admin@demo.test', '011-12345678', 'admin', null],
            ['Ahmad Rahman', 'user@demo.test', '012-3456789', 'user', 'Business Owner'],
            ['Siti Norzahira', 'siti@demo.test', '016-5678901', 'user', 'Resident'],
        ];

        foreach ($users as [$name, $email, $phone, $role, $communityType]) {
            User::firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'phone' => $phone,
                'password' => 'Demo12345!',
                'role' => $role,
                'community_type' => $communityType,
                'is_active' => true,
            ])->save();
        }
    }
}
