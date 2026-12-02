<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MahasiswaSeeder::class,
            BeasiswaScoreSeeder::class,
            ScholarshipSchemeSeeder::class,
            DemoApplicationSeeder::class,
            DemoAssessmentSeeder::class,
        ]);
    }
}
