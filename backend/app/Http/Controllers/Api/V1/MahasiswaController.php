<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exports\MahasiswaExport;
use App\Http\Requests\Mahasiswa\StoreMahasiswaRequest;
use App\Http\Requests\Mahasiswa\UpdateMahasiswaRequest;
use App\Http\Resources\MahasiswaResource;
use App\Models\Mahasiswa;
use App\Services\MahasiswaService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaController extends ApiController
{
    public function __construct(private readonly MahasiswaService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Mahasiswa::class);

        $sort = in_array($request->query('sort'), ['nama', 'ipk', 'penghasilan_ortu', 'created_at'], true)
            ? $request->query('sort')
            : 'nama';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $paginator = $this->filteredQuery($request)
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, MahasiswaResource::class);
    }

    public function store(StoreMahasiswaRequest $request): JsonResponse
    {
        $mahasiswa = $this->service->create($request->validated());

        return ApiResponse::success(
            MahasiswaResource::make($mahasiswa),
            'Data mahasiswa berhasil disimpan.',
            201,
        );
    }

    public function show(Mahasiswa $mahasiswa): JsonResponse
    {
        $this->authorize('view', $mahasiswa);

        return ApiResponse::success(
            MahasiswaResource::make($mahasiswa->load('score')),
            'Detail mahasiswa berhasil diambil.',
        );
    }

    public function update(UpdateMahasiswaRequest $request, Mahasiswa $mahasiswa): JsonResponse
    {
        $mahasiswa = $this->service->update($mahasiswa, $request->validated());

        return ApiResponse::success(
            MahasiswaResource::make($mahasiswa),
            'Data mahasiswa berhasil diperbarui.',
        );
    }

    public function destroy(Mahasiswa $mahasiswa): JsonResponse
    {
        $this->authorize('delete', $mahasiswa);

        $this->service->delete($mahasiswa);

        return ApiResponse::success(null, 'Data mahasiswa berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'data-mahasiswa-'.now()->format('Ymd-His').'.xlsx';

        return (new MahasiswaExport($this->filteredQuery($request)))->download($filename);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Mahasiswa::query()->with('score');

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';

            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('nama', 'like', $like)
                    ->orWhere('nim', 'like', $like)
                    ->orWhere('nama_pt', 'like', $like);
            });
        }

        if (is_numeric($request->query('ipk_min'))) {
            $query->where('ipk', '>=', (float) $request->query('ipk_min'));
        }

        if (is_numeric($request->query('penghasilan_max'))) {
            $query->where('penghasilan_ortu', '<=', (int) $request->query('penghasilan_max'));
        }

        return $query;
    }
}
