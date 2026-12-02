<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exports\BeasiswaScoreExport;
use App\Http\Resources\BeasiswaScoreResource;
use App\Models\BeasiswaScore;
use App\Services\BeasiswaScoreService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeasiswaScoreController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', BeasiswaScore::class);

        $sort = in_array($request->query('sort'), ['score', 'calculated_at'], true)
            ? $request->query('sort')
            : 'score';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $paginator = $this->filteredQuery($request)
            ->with('mahasiswa')
            ->orderBy($sort, $direction)
            ->orderBy('mahasiswa_id')
            ->paginate($this->perPage($request));

        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();

        $paginator->getCollection()->each(
            fn (BeasiswaScore $score, int $index) => $score->setAttribute('rank', $offset + $index + 1),
        );

        return ApiResponse::paginated($paginator, BeasiswaScoreResource::class);
    }

    public function recalculate(BeasiswaScoreService $service): JsonResponse
    {
        $this->authorize('recalculate', BeasiswaScore::class);

        $count = $service->recalculateAll();

        return ApiResponse::success(
            ['count' => $count],
            "Perhitungan selesai untuk {$count} mahasiswa.",
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'skor-beasiswa-'.now()->format('Ymd-His').'.xlsx';

        return (new BeasiswaScoreExport($this->filteredQuery($request)))->download($filename);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = BeasiswaScore::query();

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';

            $query->whereHas('mahasiswa', function (Builder $builder) use ($like): void {
                $builder->where('nama', 'like', $like)
                    ->orWhere('nim', 'like', $like)
                    ->orWhere('nama_pt', 'like', $like);
            });
        }

        return $query;
    }
}
