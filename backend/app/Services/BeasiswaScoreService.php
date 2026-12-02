<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BeasiswaScore;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\DB;

class BeasiswaScoreService
{
    public function __construct(private readonly TsukamotoService $tsukamoto) {}

    public function recalculateFor(Mahasiswa $mahasiswa): BeasiswaScore
    {
        $result = $this->tsukamoto->calculate(
            (float) $mahasiswa->ipk,
            (int) $mahasiswa->penghasilan_ortu,
        );

        return BeasiswaScore::updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id],
            [
                'score' => $result['score'],
                'detail' => $result['detail'],
                'calculated_at' => now(),
            ],
        );
    }

    public function recalculateAll(): int
    {
        $count = 0;

        DB::transaction(function () use (&$count): void {
            Mahasiswa::query()
                ->orderBy('id')
                ->chunkById(200, function ($students) use (&$count): void {
                    foreach ($students as $mahasiswa) {
                        $this->recalculateFor($mahasiswa);
                        $count++;
                    }
                });
        });

        return $count;
    }
}
