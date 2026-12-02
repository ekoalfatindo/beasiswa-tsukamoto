<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BeasiswaScore;
use App\Models\Mahasiswa;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $distribution = BeasiswaScore::query()
            ->selectRaw('
                SUM(CASE WHEN score <= 20 THEN 1 ELSE 0 END) AS bucket_0_20,
                SUM(CASE WHEN score > 20 AND score <= 40 THEN 1 ELSE 0 END) AS bucket_21_40,
                SUM(CASE WHEN score > 40 AND score <= 60 THEN 1 ELSE 0 END) AS bucket_41_60,
                SUM(CASE WHEN score > 60 AND score <= 80 THEN 1 ELSE 0 END) AS bucket_61_80,
                SUM(CASE WHEN score > 80 THEN 1 ELSE 0 END) AS bucket_81_100
            ')
            ->first();

        return [
            'total_mahasiswa' => Mahasiswa::count(),
            'ipk_tinggi' => Mahasiswa::where('ipk', '>', 3)->count(),
            'penghasilan_prioritas' => Mahasiswa::where('penghasilan_ortu', '<', 4_000_000)->count(),
            'sudah_dihitung' => BeasiswaScore::count(),
            'rata_rata_skor' => round((float) BeasiswaScore::avg('score'), 2),
            'top_scores' => BeasiswaScore::query()
                ->with('mahasiswa')
                ->orderByDesc('score')
                ->orderBy('mahasiswa_id')
                ->limit(5)
                ->get(),
            'score_distribution' => [
                ['label' => '0–20', 'count' => (int) ($distribution->bucket_0_20 ?? 0)],
                ['label' => '21–40', 'count' => (int) ($distribution->bucket_21_40 ?? 0)],
                ['label' => '41–60', 'count' => (int) ($distribution->bucket_41_60 ?? 0)],
                ['label' => '61–80', 'count' => (int) ($distribution->bucket_61_80 ?? 0)],
                ['label' => '81–100', 'count' => (int) ($distribution->bucket_81_100 ?? 0)],
            ],
            'recent_mahasiswa' => Mahasiswa::query()
                ->with('score')
                ->latest('created_at')
                ->limit(5)
                ->get(),
            'last_calculated_at' => BeasiswaScore::max('calculated_at'),
        ];
    }
}
