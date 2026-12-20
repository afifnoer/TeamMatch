<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            LecturerSeeder::class,
            StudentSeeder::class,
            CompetitionSeeder::class,
            DemoCompetitionTeamSeeder::class,
            DemoInteractionSeeder::class,
        ]);
    }
}
