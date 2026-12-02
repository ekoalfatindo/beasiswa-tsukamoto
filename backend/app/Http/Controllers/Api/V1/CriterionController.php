<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\ScholarshipCriterion;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\CriteriaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CriterionController extends ApiController
{
    public function __construct(private readonly CriteriaService $service) {}

    public function index(ScholarshipScheme $scheme): JsonResponse
    {
        return ApiResponse::success($scheme->criteria()->orderBy('sort_order')->get());
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate($this->rules());
        $criterion = $this->service->create($scheme, $data);

        return ApiResponse::success($criterion, 'Kriteria berhasil dibuat.', 201);
    }

    public function update(Request $request, ScholarshipCriterion $criterion): JsonResponse
    {
        $data = $request->validate($this->rules());
        $criterion = $this->service->update($criterion, $data);

        return ApiResponse::success($criterion, 'Kriteria berhasil diperbarui.');
    }

    public function destroy(ScholarshipCriterion $criterion): JsonResponse
    {
        $this->service->delete($criterion);

        return ApiResponse::success(null, 'Kriteria berhasil dihapus.');
    }

    private function rules(): array
    {
        return [
            'code' => 'required|string|max:40',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'data_type' => 'required|in:decimal,integer,currency,category,text',
            'unit' => 'nullable|string|max:20',
            'min_value' => 'nullable|numeric',
            'max_value' => 'nullable|numeric',
            'input_type' => 'nullable|in:number,select,text',
            'is_required' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
            'source' => 'nullable|in:application,mahasiswa,system',
            'validation_rules' => 'nullable|array',
            'requires_document' => 'nullable|boolean',
            'is_fuzzy_input' => 'nullable|boolean',
            'is_eligibility_filter' => 'nullable|boolean',
            'visible_to_student' => 'nullable|boolean',
            'category_options' => 'nullable|array',
        ];
    }
}
