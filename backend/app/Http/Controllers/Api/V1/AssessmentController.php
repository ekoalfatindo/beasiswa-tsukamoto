<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\ScholarshipAssessment;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\AssessmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends ApiController
{
    public function __construct(private readonly AssessmentService $service) {}

    public function index(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $paginator = $scheme->assessments()
            ->with('creator:id,name', 'schemeVersion:id,version')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, ScholarshipAssessmentResource::class);
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate(['version_id' => 'nullable|integer|exists:scholarship_scheme_versions,id']);
        $assessment = $this->service->run($scheme, $data['version_id'] ?? null);

        return ApiResponse::success($assessment, 'Assessment resmi berhasil dijalankan.', 201);
    }

    public function show(ScholarshipAssessment $assessment): JsonResponse
    {
        return ApiResponse::success(
            $assessment->load([
                'scheme', 'schemeVersion', 'creator:id,name',
                'results.mahasiswa', 'rankings.application.mahasiswa',
                'quotaAllocations', 'reviews.user', 'decisions.decider',
            ]),
        );
    }

    /**
     * Detail explainability satu kandidat.
     */
    public function explainability(ScholarshipAssessment $assessment, int $applicationId): JsonResponse
    {
        $result = $assessment->results()
            ->where('application_id', $applicationId)
            ->with(['application.mahasiswa', 'application.values.criterion', 'mahasiswa'])
            ->firstOrFail();

        $ranking = $assessment->rankings()->where('application_id', $applicationId)->first();
        $decision = $assessment->decisions()->where('application_id', $applicationId)->latest()->first();

        return ApiResponse::success([
            'result' => $result,
            'ranking' => $ranking,
            'decision' => $decision,
        ]);
    }
}
