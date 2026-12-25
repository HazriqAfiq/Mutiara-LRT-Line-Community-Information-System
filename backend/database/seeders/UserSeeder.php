<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $adminRoleId = Role::where('slug', 'admin')->value('id') ?? 1;
        $userRoleId = Role::where('slug', 'user')->value('id') ?? 2;

        $adminPassword = (string) env('DEMO_ADMIN_PASSWORD', '');
        $userPassword = (string) env('DEMO_USER_PASSWORD', '');
        $legacyPassword = (string) env('DEMO_LEGACY_USER_PASSWORD', '');

        if ($adminPassword === '' || $userPassword === '' || $legacyPassword === '') {
            $this->command?->warn('Demo password env vars (DEMO_ADMIN_PASSWORD, DEMO_USER_PASSWORD, DEMO_LEGACY_USER_PASSWORD) are not set. Skipping UserSeeder.');

            return;
        }

        $users = [
            [
                'name' => 'Admin User',
                'email' => 'admin@demo.test',
                'password' => Hash::make($adminPassword),
                'role_id' => $adminRoleId,
                'admin_role' => 'Project Liaison Director',
                'community_type' => null,
                'phone' => '+60 11-1234 5678',
                'address' => 'Penang LRT Project Office, George Town, Penang',
                'is_active' => true,
                'created_at' => Carbon::parse('2026-01-10T08:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-01T09:00:00+08:00')->utc(),
            ],
            [
                'name' => 'Ahmad Rahman',
                'email' => 'user@demo.test',
                'password' => Hash::make($userPassword),
                'role_id' => $userRoleId,
                'admin_role' => null,
                'community_type' => 'Business Owner',
                'phone' => '0123456789',
                'address' => '12 Jalan Utama, George Town, 10200 Penang',
                'is_active' => true,
                'created_at' => Carbon::parse('2026-10-01T10:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-01T10:00:00+08:00')->utc(),
            ],
            [
                'name' => 'Siti Norzahira',
                'email' => 'siti@demo.test',
                'password' => Hash::make($legacyPassword),
                'role_id' => $userRoleId,
                'admin_role' => null,
                'community_type' => 'Resident',
                'phone' => '+60 16-5678 9012',
                'address' => '34 Lorong Batu Lanchang, Bayan Baru, 11950 Penang',
                'is_active' => true,
                'created_at' => Carbon::parse('2026-04-22T11:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-05T08:30:00+08:00')->utc(),
            ],
            [
                'name' => 'Raj Kumar',
                'email' => 'raj@demo.test',
                'password' => Hash::make($legacyPassword),
                'role_id' => $userRoleId,
                'admin_role' => null,
                'community_type' => 'Resident',
                'phone' => '+60 14-7890 1234',
                'address' => '7 Jalan Masjid Negeri, Air Itam, 11500 Penang',
                'is_active' => false,
                'created_at' => Carbon::parse('2026-05-10T09:15:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-08-18T16:45:00+08:00')->utc(),
            ],
        ];

        foreach ($users as $item) {
            User::firstOrCreate(['email' => $item['email']], $item);
        }
    }
}
