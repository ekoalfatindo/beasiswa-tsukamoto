<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\FuzzyRule;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\ConfigurationResolver;
use App\Services\ScholarshipDss\FuzzyConfigService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FuzzyRuleController extends ApiController
{
    public function __construct(
        private readonly FuzzyConfigService $service,
        private readonly ConfigurationResolver $resolver,
    ) {}

    public function index(ScholarshipScheme $scheme): JsonResponse
    {
        $scheme->load('rules.conditions.variable', 'rules.conditions.membershipFunction', 'rules.outputMembershipFunction.variable');

        return ApiResponse::success($scheme->rules);
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate($this->rules());
        $rule = $this->service->createRule($scheme, $data);

        return ApiResponse::success($rule, 'Rule berhasil dibuat.', 201);
    }

    public function update(Request $request, FuzzyRule $rule): JsonResponse
    {
        $data = $request->validate($this->rules());
        $rule = $this->service->updateRule($rule, $data);

        return ApiResponse::success($rule, 'Rule berhasil diperbarui.');
    }

    public function toggle(FuzzyRule $rule): JsonResponse
    {
        $rule = $this->service->toggleRule($rule);

        return ApiResponse::success($rule, 'Status rule diperbarui.');
    }

    public function destroy(FuzzyRule $rule): JsonResponse
    {
        $this->service->deleteRule($rule);

        return ApiResponse::success(null, 'Rule berhasil dihapus.');
    }

    public function validateConfig(ScholarshipScheme $scheme): JsonResponse
    {
        return ApiResponse::success($this->resolver->validateScheme($scheme));
    }

    private function rules(): array
    {
        return [
            'code' => 'required|string|max:30',
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'operator' => 'nullable|in:AND,OR,and,or',
            'output_variable_code' => 'required|string|max:40',
            'output_membership_code' => 'required|string|max:40',
            'priority' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'conditions' => 'required|array|min:1',
            'conditions.*.variable_code' => 'required|string|max:40',
            'conditions.*.membership_code' => 'required|string|max:40',
        ];
    }
}
