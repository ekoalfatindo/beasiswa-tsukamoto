<?php

namespace Database\Seeders;

use App\Services\BeasiswaScoreService;
use Illuminate\Database\Seeder;

class BeasiswaScoreSeeder extends Seeder
{
    public function run(): void
    {
        app(BeasiswaScoreService::class)->recalculateAll();
    }
}
