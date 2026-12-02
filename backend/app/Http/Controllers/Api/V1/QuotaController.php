<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\ScholarshipQuota;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\AuditTrailService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class QuotaController extends ApiController
{
    public function __construct(private readonly AuditTrailService $audit) {}

    public function index(ScholarshipScheme $scheme): JsonResponse
    {
        return ApiResponse::success($scheme->quotas()->orderBy('scope')->orderBy('scope_value')->get());
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate([
            'scope' => 'required|in:total,fakultas,prodi,program_studi,kategori',
            'scope_value' => 'nullable|string|max:80',
            'quota' => 'required|integer|min:0',
        ]);

        if ($data['scope'] !== 'total' && blank($data['scope_value'] ?? null)) {
            throw ValidationException::withMessages(['scope_value' => 'scope_value wajib untuk scope non-total.']);
        }

        $this->assertTotalConsistency($scheme, $data);

        $quota = $scheme->quotas()->create($data);
        $this->audit->log('quota.created', $quota, null, $quota->getAttributes());

        return ApiResponse::success($quota, 'Kuota berhasil ditambahkan.', 201);
    }

    public function update(Request $request, ScholarshipQuota $quota): JsonResponse
    {
        $data = $request->validate([
            'scope' => 'sometimes|in:total,fakultas,prodi,program_studi,kategori',
            'scope_value' => 'nullable|string|max:80',
            'quota' => 'sometimes|integer|min:0',
        ]);

        $merged = array_merge($quota->only(['scope', 'scope_value', 'quota']), $data);
        $this->assertTotalConsistency($quota->scheme, $merged, $quota->id);

        $before = $quota->getAttributes();
        $quota->update($data);
        $this->audit->log('quota.updated', $quota, $before, $quota->fresh()->getAttributes());

        return ApiResponse::success($quota->fresh(), 'Kuota berhasil diperbarui.');
    }

    public function destroy(ScholarshipQuota $quota): JsonResponse
    {
        $snapshot = $quota->getAttributes();
        $quota->delete();
        $this->audit->log('quota.deleted', $quota, $snapshot, null);

        return ApiResponse::success(null, 'Kuota berhasil dihapus.');
    }

    /**
     * Validasi: jumlah kuota scope tidak boleh melebihi kuota total skema.
     */
    private function assertTotalConsistency(ScholarshipScheme $scheme, array $data, ?int $excludeId = null): void
    {
        $totalQuota = (int) $scheme->quota;
        if ($totalQuota <= 0) {
            return;
        }

        $scopedSum = $scheme->quotas()
            ->where('scope', '!=', 'total')
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->sum('quota');

        $incoming = ($data['scope'] ?? 'total') !== 'total' ? (int) ($data['quota'] ?? 0) : 0;

        if ($scopedSum + $incoming > $totalQuota) {
            throw ValidationException::withMessages([
                'quota' => "Total kuota scope ({$scopedSum} + {$incoming}) melebihi kuota skema ({$totalQuota}).",
            ]);
        }
    }
}
