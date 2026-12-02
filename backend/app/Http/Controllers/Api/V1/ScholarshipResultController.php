<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ScholarshipResultResource;
use App\Models\ScholarshipApplication;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Halaman "Beasiswa Saya".
 *
 * - Pengguna yang terhubung ke data mahasiswa (role Mahasiswa) hanya dapat
 *   melihat hasil miliknya sendiri. Parameter `mahasiswa_id` diabaikan agar
 *   tidak dapat dimanipulasi untuk membaca data mahasiswa lain (IDOR).
 * - Staf (Admin/Operator/Verifikator/Komite) dapat melihat seluruh data dan
 *   memfilter berdasarkan mahasiswa. Otorisasi dicek di backend.
 */
class ScholarshipResultController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $ownMahasiswaId = $user?->mahasiswa_id;

        $query = ScholarshipApplication::query()
            ->with([
                'scheme:id,code,name,academic_year,quota',
                'mahasiswa:id,nama,nim,fakultas,program_studi,semester,ipk,penghasilan_ortu',
                'assessmentResult',
                'ranking',
                'latestDecision',
            ])
            ->orderByDesc('id');

        if ($ownMahasiswaId !== null) {
            // Mahasiswa: paksa scope kepemilikan, abaikan filter dari klien.
            $query->where('mahasiswa_id', $ownMahasiswaId);
        } else {
            if (! $user?->hasPermissionTo('application-list')) {
                return ApiResponse::error('Anda tidak memiliki akses ke data hasil beasiswa.', 403);
            }

            $this->applyAdminFilters($query, $request);
        }

        $paginator = $query->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, ScholarshipResultResource::class);
    }

    private function applyAdminFilters(Builder $query, Request $request): void
    {
        if (is_numeric($request->query('scheme_id'))) {
            $query->where('scheme_id', (int) $request->query('scheme_id'));
        }

        if (is_numeric($request->query('mahasiswa_id'))) {
            $query->where('mahasiswa_id', (int) $request->query('mahasiswa_id'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->whereHas('mahasiswa', fn (Builder $builder) => $builder
                ->where('nama', 'like', $like)
                ->orWhere('nim', 'like', $like));
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $selection = trim((string) $request->query('selection', ''));
        if ($selection !== '') {
            $query->whereHas('ranking', fn (Builder $builder) => $builder->where('status', $selection));
        }
    }
}
