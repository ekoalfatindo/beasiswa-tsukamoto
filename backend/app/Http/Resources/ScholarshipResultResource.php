<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\SelectionStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ringkasan hasil beasiswa seorang pendaftar: status pendaftaran, skor fuzzy
 * terakhir, peringkat, status seleksi sistem, dan keputusan komite (bila ada).
 */
class ScholarshipResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mahasiswa = $this->relationLoaded('mahasiswa') ? $this->mahasiswa : null;
        $ranking = $this->relationLoaded('ranking') ? $this->ranking : null;
        $result = $this->relationLoaded('assessmentResult') ? $this->assessmentResult : null;
        $decision = $this->relationLoaded('latestDecision') ? $this->latestDecision : null;

        $selectionStatus = $ranking?->status;
        $selectionLabel = $selectionStatus !== null
            ? (SelectionStatus::tryFrom((string) $selectionStatus)?->label() ?? $selectionStatus)
            : null;

        return [
            'id' => $this->id,
            'application_number' => $this->application_number,
            'scheme' => $this->whenLoaded('scheme', fn () => [
                'id' => $this->scheme->id,
                'code' => $this->scheme->code,
                'name' => $this->scheme->name,
                'academic_year' => $this->scheme->academic_year,
                'quota' => $this->scheme->quota,
            ]),
            'mahasiswa' => $mahasiswa ? [
                'id' => $this->mahasiswa->id,
                'nama' => $this->mahasiswa->nama,
                'nim' => $this->mahasiswa->nim,
                'fakultas' => $this->mahasiswa->fakultas,
                'program_studi' => $this->mahasiswa->program_studi,
                'semester' => $this->mahasiswa->semester,
                'ipk' => (float) $this->mahasiswa->ipk,
                'penghasilan_ortu' => (int) $this->mahasiswa->penghasilan_ortu,
            ] : null,
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->status?->label() ?? null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'score' => $result?->score,
            'rank' => $ranking?->rank,
            'is_tie' => $ranking?->is_tie,
            'assessment_status' => $result?->status,
            'selection_status' => $selectionStatus,
            'selection_label' => $selectionLabel,
            'decision' => $decision ? [
                'final_status' => $decision->final_status,
                'reason' => $decision->reason,
                'decided_at' => $decision->decided_at?->toIso8601String(),
            ] : null,
            'assessed_at' => $result?->updated_at?->toIso8601String(),
        ];
    }
}
