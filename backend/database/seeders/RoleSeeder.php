<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => 'admin',
                'name' => 'Administrator',
                'description' => 'Project liaison officers and platform administrators.',
            ],
            [
                'slug' => 'user',
                'name' => 'Community User',
                'description' => 'Residents, commuters, pedestrians, and business owners.',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
