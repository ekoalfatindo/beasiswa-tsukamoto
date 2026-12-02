<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ScholarshipSchemeResource;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\ConfigurationResolver;
use App\Services\ScholarshipDss\SchemeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchemeController extends ApiController
{
    public function __construct(
        private readonly SchemeService $service,
        private readonly ConfigurationResolver $resolver,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = ScholarshipScheme::query()->withCount(['applications', 'rules']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->query('search').'%')
                    ->orWhere('code', 'like', '%'.$request->query('search').'%');
            });
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, ScholarshipSchemeResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $scheme = $this->service->create($data);

        return ApiResponse::success($scheme, 'Skema beasiswa berhasil dibuat.', 201);
    }

    public function show(ScholarshipScheme $scheme): JsonResponse
    {
        $scheme->load([
            'criteria', 'variables.membershipFunctions', 'rules.conditions.variable',
            'rules.conditions.membershipFunction', 'rules.outputMembershipFunction.variable',
            'quotas', 'versions',
        ]);

        return ApiResponse::success([
            'scheme' => $scheme,
            'validation' => $this->resolver->validateScheme($scheme),
        ]);
    }

    public function update(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate($this->rules());
        $scheme = $this->service->update($scheme, $data);

        return ApiResponse::success($scheme, 'Skema beasiswa berhasil diperbarui.');
    }

    public function transition(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate(['status' => 'required|string|max:40', 'reason' => 'nullable|string|max:500']);
        $scheme = $this->service->transition($scheme, $data['status'], $data['reason'] ?? null);

        return ApiResponse::success($scheme, 'Status skema berhasil diubah.');
    }

    public function createVersion(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate(['notes' => 'nullable|string|max:1000']);
        $version = $this->service->createVersion($scheme, $data['notes'] ?? null);

        return ApiResponse::success($version, 'Versi konfigurasi baru berhasil dibuat.', 201);
    }

    public function approveVersion(ScholarshipScheme $scheme, int $version): JsonResponse
    {
        $model = $scheme->versions()->findOrFail($version);
        $model = $this->service->approveVersion($model);

        return ApiResponse::success($model, 'Versi konfigurasi disetujui.');
    }

    public function lockVersion(ScholarshipScheme $scheme, int $version): JsonResponse
    {
        $model = $scheme->versions()->findOrFail($version);
        $model = $this->service->lockVersion($model);

        return ApiResponse::success($model, 'Versi konfigurasi dikunci.');
    }

    public function validateConfig(ScholarshipScheme $scheme): JsonResponse
    {
        return ApiResponse::success($this->resolver->validateScheme($scheme));
    }

    private function rules(): array
    {
        return [
            'code' => 'required|string|max:30',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string',
            'academic_year' => 'required|string|max:12',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date',
            'registration_start' => 'nullable|date',
            'registration_end' => 'nullable|date',
            'quota' => 'nullable|integer|min:0',
            'reserve_count' => 'nullable|integer|min:0',
            'requires_verification' => 'nullable|boolean',
            'eligibility' => 'nullable|array',
            'requirements' => 'nullable|string',
            'ranking_policy' => 'nullable|array',
            'tie_breaker_policy' => 'nullable|array',
        ];
    }
}
