<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\SchemeStatus;
use App\Http\Resources\MahasiswaResource;
use App\Http\Resources\ScholarshipResultResource;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipScheme;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends ApiController
{
    public function index(Request $request, DashboardService $service): JsonResponse
    {
        $user = $request->user();

        // Mahasiswa hanya boleh melihat ringkasan miliknya sendiri.
        if ($user instanceof User && $user->mahasiswa_id !== null) {
            return $this->studentDashboard($user);
        }

        $summary = $service->summary();

        return ApiResponse::success([
            'stats' => [
                'total_mahasiswa' => $summary['total_mahasiswa'],
                'ipk_tinggi' => $summary['ipk_tinggi'],
                'penghasilan_prioritas' => $summary['penghasilan_prioritas'],
                'sudah_dihitung' => $summary['sudah_dihitung'],
                'rata_rata_skor' => $summary['rata_rata_skor'],
            ],
            'score_distribution' => $summary['score_distribution'],
            'top_scores' => $summary['top_scores']
                ->values()
                ->map(fn ($score, int $index): array => [
                    'rank' => $index + 1,
                    'score' => (float) $score->score,
                    'mahasiswa' => MahasiswaResource::make($score->mahasiswa)->resolve(),
                ]),
            'recent_mahasiswa' => MahasiswaResource::collection(
                $summary['recent_mahasiswa'],
            )->resolve(),
            'last_calculated_at' => $summary['last_calculated_at']
                ? Carbon::parse($summary['last_calculated_at'])->toIso8601String()
                : null,
        ], 'Data dashboard berhasil diambil.');
    }

    /**
     * Ringkasan portal mahasiswa: identitas, skor, dan status pendaftaran
     * milik pengguna sendiri. Tidak ada data mahasiswa lain yang dikirim.
     */
    private function studentDashboard(User $user): JsonResponse
    {
        $mahasiswa = $user->mahasiswa()->with('score')->first();

        $applications = ScholarshipApplication::query()
            ->where('mahasiswa_id', $user->mahasiswa_id)
            ->with([
                'scheme:id,code,name,academic_year,quota',
                'mahasiswa:id,nama,nim,fakultas,program_studi,semester,ipk,penghasilan_ortu',
                'assessmentResult',
                'ranking',
                'latestDecision',
            ])
            ->orderByDesc('id')
            ->get();

        $openSchemes = ScholarshipScheme::query()
            ->where('status', SchemeStatus::OpenRegistration->value)
            ->count();

        return ApiResponse::success([
            'mode' => 'student',
            'mahasiswa' => $mahasiswa ? MahasiswaResource::make($mahasiswa)->resolve() : null,
            'applications' => ScholarshipResultResource::collection($applications)->resolve(),
            'open_scheme_count' => $openSchemes,
        ], 'Data dashboard mahasiswa berhasil diambil.');
    }
}
