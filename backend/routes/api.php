<?php

use App\Http\Controllers\Api\V1\AnalysisResetController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AssessmentController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BeasiswaScoreController;
use App\Http\Controllers\Api\V1\CommitteeController;
use App\Http\Controllers\Api\V1\CriterionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FuzzyRuleController;
use App\Http\Controllers\Api\V1\FuzzyVariableController;
use App\Http\Controllers\Api\V1\MahasiswaController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\QuotaController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SchemeController;
use App\Http\Controllers\Api\V1\ScholarshipResultController;
use App\Http\Controllers\Api\V1\SimulationController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:forgot-password');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:password-reset');

    Route::middleware(['auth:sanctum', 'password.changed'])->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/change-password', [AuthController::class, 'changePassword'])
            ->middleware('throttle:password-change');

        Route::get('dashboard', [DashboardController::class, 'index']);

        Route::get('mahasiswas/export', [MahasiswaController::class, 'export'])
            ->middleware('permission:report-export');
        Route::apiResource('mahasiswas', MahasiswaController::class);

        Route::get('beasiswa-scores/export', [BeasiswaScoreController::class, 'export'])
            ->middleware('permission:report-export');
        Route::post('beasiswa-scores/recalculate', [BeasiswaScoreController::class, 'recalculate'])
            ->middleware('permission:beasiswa-calculate');
        Route::get('beasiswa-scores', [BeasiswaScoreController::class, 'index'])
            ->middleware('permission:beasiswa-list');

        Route::apiResource('users', UserController::class);
        Route::post('users/reset-default', [UserController::class, 'resetDefaultAll'])
            ->middleware(['permission:user-reset-password', 'throttle:admin-password-reset']);
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->middleware(['permission:user-reset-password', 'throttle:admin-password-reset']);
        Route::post('users/{user}/reset-default', [UserController::class, 'resetDefault'])
            ->middleware(['permission:user-reset-password', 'throttle:admin-password-reset']);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', [PermissionController::class, 'index'])
            ->middleware('permission:role-list');

        // ===================== SCHOLARSHIP DSS =====================

        // Skema beasiswa + versioning konfigurasi
        Route::get('schemes', [SchemeController::class, 'index'])->middleware('permission:scheme-list');
        Route::post('schemes', [SchemeController::class, 'store'])->middleware('permission:scheme-create');
        Route::get('schemes/{scheme}', [SchemeController::class, 'show'])->middleware('permission:scheme-list');
        Route::put('schemes/{scheme}', [SchemeController::class, 'update'])->middleware('permission:scheme-edit');
        Route::post('schemes/{scheme}/transition', [SchemeController::class, 'transition'])->middleware('permission:scheme-edit');
        Route::post('schemes/{scheme}/versions', [SchemeController::class, 'createVersion'])->middleware('permission:scheme-edit');
        Route::post('schemes/{scheme}/versions/{version}/approve', [SchemeController::class, 'approveVersion'])->middleware('permission:scheme-approve');
        Route::post('schemes/{scheme}/versions/{version}/lock', [SchemeController::class, 'lockVersion'])->middleware('permission:scheme-approve');
        Route::get('schemes/{scheme}/validate', [SchemeController::class, 'validateConfig'])->middleware('permission:scheme-list');

        // Kriteria
        Route::get('schemes/{scheme}/criteria', [CriterionController::class, 'index'])->middleware('permission:scheme-list');
        Route::post('schemes/{scheme}/criteria', [CriterionController::class, 'store'])->middleware('permission:scheme-edit');
        Route::put('criteria/{criterion}', [CriterionController::class, 'update'])->middleware('permission:scheme-edit');
        Route::delete('criteria/{criterion}', [CriterionController::class, 'destroy'])->middleware('permission:scheme-edit');

        // Variabel fuzzy + membership function
        Route::get('schemes/{scheme}/variables', [FuzzyVariableController::class, 'index'])->middleware('permission:scheme-list');
        Route::post('schemes/{scheme}/variables', [FuzzyVariableController::class, 'store'])->middleware('permission:fuzzy-config');
        Route::put('variables/{variable}', [FuzzyVariableController::class, 'update'])->middleware('permission:fuzzy-config');
        Route::delete('variables/{variable}', [FuzzyVariableController::class, 'destroy'])->middleware('permission:fuzzy-config');
        Route::post('variables/{variable}/membership-functions', [FuzzyVariableController::class, 'storeMembershipFunction'])->middleware('permission:fuzzy-config');
        Route::put('membership-functions/{membershipFunction}', [FuzzyVariableController::class, 'updateMembershipFunction'])->middleware('permission:fuzzy-config');
        Route::delete('membership-functions/{membershipFunction}', [FuzzyVariableController::class, 'destroyMembershipFunction'])->middleware('permission:fuzzy-config');
        Route::get('membership-functions/{membershipFunction}/chart', [FuzzyVariableController::class, 'chart'])->middleware('permission:scheme-list');

        // Rule base
        Route::get('schemes/{scheme}/rules', [FuzzyRuleController::class, 'index'])->middleware('permission:scheme-list');
        Route::post('schemes/{scheme}/rules', [FuzzyRuleController::class, 'store'])->middleware('permission:rule-manage');
        Route::put('rules/{rule}', [FuzzyRuleController::class, 'update'])->middleware('permission:rule-manage');
        Route::post('rules/{rule}/toggle', [FuzzyRuleController::class, 'toggle'])->middleware('permission:rule-manage');
        Route::delete('rules/{rule}', [FuzzyRuleController::class, 'destroy'])->middleware('permission:rule-manage');
        Route::get('schemes/{scheme}/rules/validate', [FuzzyRuleController::class, 'validateConfig'])->middleware('permission:scheme-list');

        // Kuota
        Route::get('schemes/{scheme}/quotas', [QuotaController::class, 'index'])->middleware('permission:scheme-list');
        Route::post('schemes/{scheme}/quotas', [QuotaController::class, 'store'])->middleware('permission:scheme-edit');
        Route::put('quotas/{quota}', [QuotaController::class, 'update'])->middleware('permission:scheme-edit');
        Route::delete('quotas/{quota}', [QuotaController::class, 'destroy'])->middleware('permission:scheme-edit');

        // Hasil beasiswa — dipakai halaman "Beasiswa Saya" (scope otomatis
        // berdasarkan role: mahasiswa hanya data sendiri, staf seluruh data).
        Route::get('scholarship-results', [ScholarshipResultController::class, 'index']);

        // Aplikasi beasiswa — portal mahasiswa
        Route::get('my/scholarships', [ApplicationController::class, 'mySchemes']);
        Route::get('my/scholarships/{scheme}', [ApplicationController::class, 'showForStudent']);
        Route::post('my/scholarships/{scheme}/apply', [ApplicationController::class, 'startApplication']);
        Route::put('my/applications/{application}/values', [ApplicationController::class, 'saveValues']);
        Route::post('my/applications/{application}/submit', [ApplicationController::class, 'submit']);
        Route::post('my/applications/{application}/documents', [ApplicationController::class, 'uploadDocument']);
        Route::get('documents/{document}/download', [ApplicationController::class, 'downloadDocument']);

        // Aplikasi beasiswa — admin/verifier
        Route::get('applications', [ApplicationController::class, 'index'])->middleware('permission:application-list');
        Route::get('applications/{application}', [ApplicationController::class, 'show'])->middleware('permission:application-list');
        Route::post('applications/{application}/verify', [ApplicationController::class, 'verify'])->middleware('permission:verification-verify');
        Route::post('applications/{application}/reject', [ApplicationController::class, 'reject'])->middleware('permission:verification-verify');
        Route::post('documents/{document}/verify', [ApplicationController::class, 'verifyDocument'])->middleware('permission:verification-verify');

        // Simulasi
        Route::get('schemes/{scheme}/simulations', [SimulationController::class, 'index'])->middleware('permission:simulation-run');
        Route::post('schemes/{scheme}/simulations', [SimulationController::class, 'store'])->middleware('permission:simulation-run');
        Route::get('simulations/{simulation}', [SimulationController::class, 'show'])->middleware('permission:simulation-run');
        Route::post('simulations/compare', [SimulationController::class, 'compare'])->middleware('permission:simulation-run');

        // Assessment resmi
        Route::get('schemes/{scheme}/assessments', [AssessmentController::class, 'index'])->middleware('permission:assessment-list');
        Route::post('schemes/{scheme}/assessments', [AssessmentController::class, 'store'])->middleware('permission:assessment-run');
        Route::get('assessments/{assessment}', [AssessmentController::class, 'show'])->middleware('permission:assessment-list');
        Route::get('assessments/{assessment}/explainability/{application}', [AssessmentController::class, 'explainability'])->middleware('permission:assessment-list');

        // Komite
        Route::post('assessments/{assessment}/review', [CommitteeController::class, 'review'])->middleware('permission:committee-review');
        Route::post('assessments/{assessment}/decisions', [CommitteeController::class, 'decide'])->middleware('permission:committee-decide');
        Route::post('assessments/{assessment}/finalize', [CommitteeController::class, 'finalize'])->middleware('permission:committee-decide');

        // Audit trail
        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit-view');

        // Reset data analisis (sesi seleksi baru)
        Route::get('analysis/reset-preview', [AnalysisResetController::class, 'preview'])
            ->middleware('permission:analysis-reset');
        Route::post('analysis/reset', [AnalysisResetController::class, 'store'])
            ->middleware(['permission:analysis-reset', 'throttle:analysis-reset']);
    });
});
