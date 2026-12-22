<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo accounts from frontend/src/mocks/users.js. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Admin User', 'admin@demo.test', 'Demo12345!', 'admin', null],
            ['Ahmad Rahman', 'user@demo.test', 'Demo12345!', 'user', 'Business Owner'],
            ['Siti Norzahira', 'siti@demo.test', 'demo1234', 'user', 'Resident'],
            ['Raj Kumar', 'raj@demo.test', 'demo1234', 'user', 'Resident'],
        ];

        foreach ($users as [$name, $email, $password, $role, $communityType]) {
            User::firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'password' => $password,
                'role' => $role,
                'community_type' => $communityType,
            ])->save();
        }
    }
}
