<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\ScholarshipAssessment;
use App\Services\ScholarshipDss\CommitteeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommitteeController extends ApiController
{
    public function __construct(private readonly CommitteeService $service) {}

    public function review(Request $request, ScholarshipAssessment $assessment): JsonResponse
    {
        $data = $request->validate([
            'recommendation' => 'required|string|max:30',
            'notes' => 'nullable|string|max:4000',
        ]);

        $review = $this->service->submitReview($assessment, $data);

        return ApiResponse::success($review, 'Review komite disimpan.');
    }

    public function decide(Request $request, ScholarshipAssessment $assessment): JsonResponse
    {
        $data = $request->validate([
            'application_id' => 'required|integer|exists:scholarship_applications,id',
            'final_status' => 'required|in:recommended,reserve,not_recommended',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:4000',
        ]);

        $decision = $this->service->decide($assessment, (int) $data['application_id'], $data);

        return ApiResponse::success($decision, 'Keputusan komite dicatat.', 201);
    }

    public function finalize(Request $request, ScholarshipAssessment $assessment): JsonResponse
    {
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        $assessment = $this->service->finalize($assessment, $data['reason'] ?? null);

        return ApiResponse::success($assessment, 'Assessment difinalisasi.');
    }
}
