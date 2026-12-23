<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LecturerSeeder::class,
            StudentSeeder::class,
        ]);
    }
}
