<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\AnalysisResetService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnalysisResetController extends ApiController
{
    public function __construct(private readonly AnalysisResetService $service) {}

    /**
     * Ringkasan data yang akan dihapus, dipakai dialog konfirmasi.
     */
    public function preview(): JsonResponse
    {
        Gate::authorize('reset-analysis');

        return ApiResponse::success([
            'counts' => $this->service->preview(),
            'generated_at' => now()->toIso8601String(),
        ], 'Pratinjau reset data analisis berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('reset-analysis');

        $request->validate([
            'confirmation' => ['required', 'string', 'in:RESET'],
        ], [
            'confirmation.required' => 'Ketik RESET untuk mengonfirmasi tindakan ini.',
            'confirmation.in' => 'Konfirmasi tidak sesuai. Ketik RESET dengan huruf kapital.',
        ]);

        $counts = $this->service->reset($request->user());

        return ApiResponse::success(
            $counts,
            'Data analisis berhasil direset. Sistem siap digunakan untuk seleksi beasiswa yang baru.',
        );
    }
}
