<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            AnnouncementSeeder::class,
            RoadClosureSeeder::class,
            MapLocationSeeder::class,
            FeedbackSeeder::class,
        ]);
    }
}
