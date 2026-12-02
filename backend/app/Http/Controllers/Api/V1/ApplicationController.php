<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ScholarshipApplicationResource;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipDocument;
use App\Models\ScholarshipScheme;
use App\Services\ScholarshipDss\ApplicationService;
use App\Services\ScholarshipDss\DocumentService;
use App\Services\ScholarshipDss\InputResolver;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends ApiController
{
    public function __construct(
        private readonly ApplicationService $service,
        private readonly DocumentService $documents,
        private readonly InputResolver $inputResolver,
    ) {}

    // ---------- Portal mahasiswa ----------

    public function mySchemes(Request $request): JsonResponse
    {
        $mahasiswaId = $request->user()->mahasiswa_id;
        if (! $mahasiswaId) {
            return ApiResponse::error('Akun tidak terhubung ke data mahasiswa.', 403);
        }

        $schemes = $this->service->openSchemesForStudent();
        $applications = ScholarshipApplication::where('mahasiswa_id', $mahasiswaId)
            ->whereIn('scheme_id', $schemes->pluck('id'))
            ->get()->keyBy('scheme_id');

        return ApiResponse::success([
            'schemes' => $schemes->map(fn ($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'description' => $s->description,
                'academic_year' => $s->academic_year,
                'period_end' => $s->period_end?->toDateString(),
                'registration_end' => $s->registration_end?->toDateString(),
                'quota' => $s->quota,
                'application' => $applications->get($s->id),
            ]),
        ]);
    }

    public function showForStudent(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $mahasiswaId = $request->user()->mahasiswa_id;
        abort_unless($mahasiswaId, 403, 'Akun tidak terhubung ke data mahasiswa.');

        $scheme->load(['criteria' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'variables.membershipFunctions', 'requirements']);

        $application = ScholarshipApplication::where('scheme_id', $scheme->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->with(['values', 'documents.verifications', 'mahasiswa'])
            ->first();

        return ApiResponse::success([
            'scheme' => $scheme,
            'application' => $application,
        ]);
    }

    public function startApplication(Request $request, ScholarshipScheme $scheme): JsonResponse
    {
        $mahasiswaId = $request->user()->mahasiswa_id;
        abort_unless($mahasiswaId, 403);

        $application = $this->service->getOrCreateDraft($scheme, $mahasiswaId);

        return ApiResponse::success($application->load('values'), 'Aplikasi berhasil disiapkan.', 201);
    }

    public function saveValues(Request $request, ScholarshipApplication $application): JsonResponse
    {
        $this->authorizeOwnership($request, $application);

        $data = $request->validate([
            'values' => 'required|array',
            'values.*.criteria_id' => 'required|integer|exists:scholarship_criteria,id',
            'values.*.value_numeric' => 'nullable|numeric',
            'values.*.value_text' => 'nullable|string|max:500',
            'values.*.value_category' => 'nullable|string|max:80',
        ]);

        $application = $this->service->saveValues($application, $data['values']);

        return ApiResponse::success($application, 'Nilai kriteria berhasil disimpan.');
    }

    public function submit(Request $request, ScholarshipApplication $application): JsonResponse
    {
        $this->authorizeOwnership($request, $application);
        $application = $this->service->submit($application);

        return ApiResponse::success($application, 'Aplikasi berhasil dikirim untuk verifikasi.');
    }

    public function uploadDocument(Request $request, ScholarshipApplication $application): JsonResponse
    {
        $this->authorizeOwnership($request, $application);

        $data = $request->validate([
            'document_type' => 'required|string|max:60|regex:/^[A-Za-z0-9_-]+$/',
            'file' => 'required|file|max:5120',
        ]);

        $document = $this->documents->upload(
            $application,
            $data['document_type'],
            $request->file('file'),
        );

        return ApiResponse::success($document, 'Dokumen berhasil diunggah.', 201);
    }

    public function downloadDocument(Request $request, int $documentId): mixed
    {
        $document = ScholarshipDocument::with('application')->findOrFail($documentId);

        // FIX SEC-002: Mahasiswa hanya boleh mengunduh dokumen miliknya.
        // Pengguna non-mahasiswa wajib memiliki permission application-list
        // (admin/verifier) — bukan sekadar terautentikasi.
        $mahasiswaId = $request->user()->mahasiswa_id;
        if ($mahasiswaId) {
            if ($document->application->mahasiswa_id !== $mahasiswaId) {
                abort(403);
            }
        } elseif (! $request->user()->hasPermissionTo('application-list')) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        return $this->documents->download($document);
    }

    // ---------- Admin/verifier ----------

    public function index(Request $request): JsonResponse
    {
        $query = ScholarshipApplication::query()
            ->with(['scheme', 'mahasiswa', 'values.criterion', 'documents'])
            ->orderByDesc('id');

        if ($request->filled('scheme_id')) {
            $query->where('scheme_id', $request->query('scheme_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('search')) {
            $query->whereHas('mahasiswa', fn ($q) => $q
                ->where('nama', 'like', '%'.$request->query('search').'%')
                ->orWhere('nim', 'like', '%'.$request->query('search').'%'));
        }

        return ApiResponse::paginated(
            $query->paginate($this->perPage($request)),
            ScholarshipApplicationResource::class,
        );
    }

    public function show(ScholarshipApplication $application): JsonResponse
    {
        $application->load([
            'scheme.criteria', 'mahasiswa', 'values.criterion',
            'documents.verifications.verifier', 'verifier',
        ]);

        // Sertakan hasil fuzzy terakhir (explainability) bila ada.
        $latestResult = $application->assessmentResult;

        return ApiResponse::success([
            'application' => $application,
            'assessment_result' => $latestResult,
        ]);
    }

    public function verify(Request $request, ScholarshipApplication $application): JsonResponse
    {
        $data = $request->validate([
            'approved' => 'required|boolean',
            'notes' => 'nullable|string|max:2000',
            'reason' => 'nullable|string|max:500',
        ]);

        $application = $this->service->verify(
            $application,
            (bool) $data['approved'],
            $data['notes'] ?? null,
            $data['reason'] ?? null,
        );

        return ApiResponse::success($application, 'Verifikasi aplikasi disimpan.');
    }

    public function reject(Request $request, ScholarshipApplication $application): JsonResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:2000']);
        $application = $this->service->reject($application, $data['reason']);

        return ApiResponse::success($application, 'Aplikasi ditolak.');
    }

    public function verifyDocument(Request $request, int $documentId): JsonResponse
    {
        $document = ScholarshipDocument::findOrFail($documentId);

        $data = $request->validate([
            'status' => 'required|in:verified,rejected,under_review',
            'notes' => 'nullable|string|max:2000',
            'rejection_reason' => 'nullable|string|max:2000',
        ]);

        $document = $this->documents->verify(
            $document,
            $data['status'],
            $data['notes'] ?? null,
            $data['rejection_reason'] ?? null,
        );

        return ApiResponse::success($document, 'Verifikasi dokumen disimpan.');
    }

    private function authorizeOwnership(Request $request, ScholarshipApplication $application): void
    {
        $mahasiswaId = $request->user()->mahasiswa_id;
        abort_unless($mahasiswaId && $application->mahasiswa_id === $mahasiswaId, 403);
    }
}
