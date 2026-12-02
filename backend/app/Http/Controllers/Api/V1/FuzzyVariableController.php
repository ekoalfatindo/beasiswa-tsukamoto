<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\FuzzyMembershipFunction;
use App\Models\FuzzyVariable;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\FuzzyConfigService;
use App\Services\ScholarshipDss\FuzzyEngine\MembershipFunctionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FuzzyVariableController extends ApiController
{
    public function __construct(
        private readonly FuzzyConfigService $service,
        private readonly MembershipFunctionService $membership,
    ) {}

    public function index(ScholarshipScheme $scheme): JsonResponse
    {
        $scheme->load('variables.membershipFunctions', 'variables.criterion');

        return ApiResponse::success($scheme->variables);
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate($this->variableRules());
        $variable = $this->service->createVariable($scheme, $data);

        return ApiResponse::success($variable, 'Variabel fuzzy berhasil dibuat.', 201);
    }

    public function update(Request $request, FuzzyVariable $variable): JsonResponse
    {
        $data = $request->validate($this->variableRules());
        $variable = $this->service->updateVariable($variable, $data);

        return ApiResponse::success($variable, 'Variabel fuzzy berhasil diperbarui.');
    }

    public function destroy(FuzzyVariable $variable): JsonResponse
    {
        $this->service->deleteVariable($variable);

        return ApiResponse::success(null, 'Variabel fuzzy berhasil dihapus.');
    }

    // ---------- Membership functions ----------

    public function storeMembershipFunction(Request $request, FuzzyVariable $variable): JsonResponse
    {
        $data = $request->validate($this->mfRules());
        $mf = $this->service->createMembershipFunction($variable, $data);

        return ApiResponse::success($mf, 'Membership function berhasil dibuat.', 201);
    }

    public function updateMembershipFunction(Request $request, FuzzyMembershipFunction $membershipFunction): JsonResponse
    {
        $data = $request->validate($this->mfRules());
        $mf = $this->service->updateMembershipFunction($membershipFunction, $data);

        return ApiResponse::success($mf, 'Membership function berhasil diperbarui.');
    }

    public function destroyMembershipFunction(FuzzyMembershipFunction $membershipFunction): JsonResponse
    {
        $this->service->deleteMembershipFunction($membershipFunction);

        return ApiResponse::success(null, 'Membership function berhasil dihapus.');
    }

    /**
     * Sampling kurva membership untuk visualisasi chart.
     */
    public function chart(Request $request, FuzzyMembershipFunction $membershipFunction): JsonResponse
    {
        $variable = $membershipFunction->variable;
        $points = $request->integer('points', 100);

        $min = (float) ($request->query('min') ?? $variable->domain_min);
        $max = (float) ($request->query('max') ?? $variable->domain_max);

        try {
            $series = $this->membership->sample(
                $membershipFunction->type,
                $membershipFunction->parameters ?? [],
                $min,
                $max,
                $points,
            );
        } catch (\Throwable $e) {
            return ApiResponse::error('Parameter membership function tidak valid: '.$e->getMessage(), 422);
        }

        return ApiResponse::success([
            'variable' => ['code' => $variable->code, 'name' => $variable->name, 'domain_min' => $variable->domain_min, 'domain_max' => $variable->domain_max],
            'membership_function' => [
                'code' => $membershipFunction->code,
                'label' => $membershipFunction->label,
                'type' => $membershipFunction->type,
                'parameters' => $membershipFunction->parameters,
            ],
            'series' => $series,
        ]);
    }

    private function variableRules(): array
    {
        return [
            'criteria_id' => 'nullable|exists:scholarship_criteria,id',
            'code' => 'required|string|max:40',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'role' => 'required|in:input,output',
            'data_type' => 'nullable|in:decimal,integer,currency,category',
            'domain_min' => 'required|numeric',
            'domain_max' => 'required|numeric|gt:domain_min',
            'unit' => 'nullable|string|max:20',
            'normalization' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    private function mfRules(): array
    {
        return [
            'code' => 'required|string|max:40',
            'label' => 'required|string|max:80',
            'type' => 'required|in:linear_up,linear_down,triangular,trapezoidal',
            'parameters' => 'required|array',
            'parameters.a' => 'nullable|numeric',
            'parameters.b' => 'nullable|numeric',
            'parameters.c' => 'nullable|numeric',
            'parameters.d' => 'nullable|numeric',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }
}
