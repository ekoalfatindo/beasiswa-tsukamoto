<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\AssessmentStatus;
use App\Enums\SelectionStatus;
use App\Models\CommitteeDecision;
use App\Models\CommitteeReview;
use App\Models\ScholarshipAssessment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Committee review & finalization.
 *
 * Keputusan komite disimpan terpisah dari hasil algoritma — hasil sistem
 * (rankings/results) tidak pernah ditimpa oleh keputusan manual.
 */
final class CommitteeService
{
    public function __construct(private readonly AuditTrailService $audit) {}

    public function submitReview(ScholarshipAssessment $assessment, array $data): CommitteeReview
    {
        $this->assertReviewable($assessment);

        $review = CommitteeReview::updateOrCreate(
            ['assessment_id' => $assessment->id, 'user_id' => auth()->id()],
            [
                'recommendation' => $data['recommendation'],
                'notes' => $data['notes'] ?? null,
                'status' => 'submitted',
                'reviewed_at' => now(),
            ],
        );

        $this->audit->log('committee.review_submitted', $review, null, $review->getAttributes());

        return $review;
    }

    /**
     * Keputusan final per kandidat. Mengubah status seleksi calon penerima
     * tanpa menghapus hasil algoritma.
     */
    public function decide(ScholarshipAssessment $assessment, int $applicationId, array $data): CommitteeDecision
    {
        $this->assertReviewable($assessment);

        $result = $assessment->results()->where('application_id', $applicationId)->firstOrFail();
        $ranking = $assessment->rankings()->where('application_id', $applicationId)->first();

        $allowed = [
            SelectionStatus::Recommended->value,
            SelectionStatus::Reserve->value,
            SelectionStatus::NotRecommended->value,
        ];

        $finalStatus = $data['final_status'];
        if (! in_array($finalStatus, $allowed, true)) {
            throw ValidationException::withMessages(['final_status' => 'Status keputusan tidak valid.']);
        }

        // Override wajib alasan.
        $systemStatus = $ranking?->status ?? $result->status;
        if ($finalStatus !== $systemStatus && blank($data['reason'] ?? null)) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan wajib diisi ketika keputusan berbeda dari rekomendasi sistem.',
            ]);
        }

        return DB::transaction(function () use ($assessment, $result, $ranking, $data, $finalStatus, $systemStatus) {
            // Satu keputusan final per kandidat per assessment — keputusan
            // ulang menimpa yang lama (riwayat tetap ada di audit_logs).
            $decision = CommitteeDecision::updateOrCreate(
                [
                    'assessment_id' => $assessment->id,
                    'application_id' => $result->application_id,
                ],
                [
                    'system_status' => $systemStatus,
                    'final_status' => $finalStatus,
                    'reason' => $data['reason'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                    'before_score' => $result->score,
                    'before_rank' => $ranking?->rank,
                ],
            );

            // Ranking status diperbarui sesuai keputusan (rank/score tetap).
            if ($ranking !== null) {
                $ranking->update(['status' => $finalStatus]);
            } else {
                // Kandidat no_applicable_rule tidak memiliki ranking row.
                // Jangan buat ranking dengan rank palsu — catat hanya jika rank tersedia.
                if ($result->rank !== null) {
                    $assessment->rankings()->create([
                        'application_id' => $result->application_id,
                        'rank' => $result->rank,
                        'score' => $result->score,
                        'status' => $finalStatus,
                        'is_tie' => false,
                    ]);
                }
            }

            // Sinkronkan alokasi kuota dengan status final — keputusan komite
            // tidak boleh meninggalkan quota_allocation yang bertentangan
            // dengan ranking.status.
            $allocation = $assessment->quotaAllocations()
                ->where('application_id', $result->application_id)->first();
            if ($finalStatus === SelectionStatus::Recommended->value) {
                if ($allocation === null) {
                    $assessment->quotaAllocations()->create([
                        'application_id' => $result->application_id,
                        'scholarship_quota_id' => null,
                        'status' => SelectionStatus::Recommended->value,
                        'allocated_at' => now(),
                    ]);
                } else {
                    $allocation->update([
                        'status' => SelectionStatus::Recommended->value,
                        'allocated_at' => now(),
                    ]);
                }
            } elseif ($allocation !== null) {
                $allocation->update(['status' => $finalStatus, 'allocated_at' => null]);
            }

            $this->audit->log('committee.decision', $decision, [
                'system_status' => $systemStatus,
                'before_rank' => $ranking?->rank,
            ], $decision->getAttributes(), $data['reason'] ?? null);

            return $decision;
        });
    }

    /**
     * Finalisasi assessment — ditutup untuk perubahan keputusan.
     */
    public function finalize(ScholarshipAssessment $assessment, ?string $reason = null): ScholarshipAssessment
    {
        $status = $assessment->status instanceof AssessmentStatus
            ? $assessment->status->value
            : (string) $assessment->status;

        if ($status !== 'completed') {
            throw ValidationException::withMessages([
                'status' => 'Hanya assessment completed yang dapat difinalisasi.',
            ]);
        }

        // FIX BUG-003: $undecided dihitung dan sekarang digunakan —
        // finalisasi diblokir bila ada kandidat ranked yang belum ada keputusan komite.
        // Kandidat tanpa ranking (no_applicable_rule, invalid_input) dikecualikan.
        $undecided = $assessment->results()
            ->whereNotNull('rank')
            ->whereDoesntHave('application.decisions', fn ($q) => $q->where('assessment_id', $assessment->id))
            ->count();

        if ($undecided > 0) {
            throw ValidationException::withMessages([
                'decisions' => "Masih terdapat {$undecided} kandidat dalam peringkat yang belum mendapat keputusan komite.",
            ]);
        }

        $before = $assessment->getAttributes();
        $assessment->update(['status' => 'finalized']);

        $this->audit->log('assessment.finalized', $assessment, $before, $assessment->fresh()->getAttributes(), $reason);

        return $assessment->fresh();
    }

    private function assertReviewable(ScholarshipAssessment $assessment): void
    {
        // FIX: hanya assessment 'completed' yang bisa di-review/decide.
        // Setelah 'finalized', keputusan tidak boleh diubah.
        $status = $assessment->status instanceof AssessmentStatus
            ? $assessment->status->value
            : (string) $assessment->status;

        if ($status !== 'completed') {
            throw ValidationException::withMessages([
                'status' => 'Assessment belum selesai atau sudah difinalisasi; review tidak dapat dilakukan.',
            ]);
        }
    }
}
