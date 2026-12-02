<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\FuzzySimulation;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\SimulationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimulationController extends ApiController
{
    public function __construct(private readonly SimulationService $service) {}

    public function index(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $paginator = $scheme->simulations()
            ->with('creator:id,name')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        return ApiResponse::paginated($paginator, FuzzySimulationResource::class);
    }

    public function store(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'quota' => 'nullable|integer|min:0',
            'reserve_count' => 'nullable|integer|min:0',
            'parameters' => 'nullable|array',
        ]);

        $simulation = $this->service->run($scheme, $data);

        return ApiResponse::success($simulation, 'Simulasi berhasil dijalankan.', 201);
    }

    public function show(FuzzySimulation $simulation): JsonResponse
    {
        return ApiResponse::success(
            $simulation->load(['results.mahasiswa', 'scheme', 'creator:id,name']),
        );
    }

    public function compare(Request $request): JsonResponse
    {
        $data = $request->validate([
            'simulation_a' => 'required|integer|exists:fuzzy_simulations,id',
            'simulation_b' => 'required|integer|exists:fuzzy_simulations,id',
        ]);

        $a = FuzzySimulation::with('results')->findOrFail($data['simulation_a']);
        $b = FuzzySimulation::with('results')->findOrFail($data['simulation_b']);

        return ApiResponse::success($this->service->compare($a, $b));
    }
}
