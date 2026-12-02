<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScholarshipSchemeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'academic_year' => $this->academic_year,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'registration_start' => $this->registration_start?->toDateString(),
            'registration_end' => $this->registration_end?->toDateString(),
            'quota' => $this->quota,
            'reserve_count' => $this->reserve_count,
            'requires_verification' => $this->requires_verification,
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->status?->label() ?? null,
            'eligibility' => $this->eligibility,
            'requirements' => $this->requirements,
            'ranking_policy' => $this->ranking_policy,
            'tie_breaker_policy' => $this->tie_breaker_policy,
            'current_version' => $this->current_version,
            'applications_count' => $this->whenCounted('applications'),
            'rules_count' => $this->whenCounted('rules'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
