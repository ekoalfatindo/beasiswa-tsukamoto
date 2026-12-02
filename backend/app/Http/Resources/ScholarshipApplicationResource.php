<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScholarshipApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_number' => $this->application_number,
            'scheme_id' => $this->scheme_id,
            'scheme' => $this->whenLoaded('scheme', fn () => [
                'id' => $this->scheme->id,
                'code' => $this->scheme->code,
                'name' => $this->scheme->name,
            ]),
            'mahasiswa_id' => $this->mahasiswa_id,
            'mahasiswa' => $this->whenLoaded('mahasiswa', fn () => [
                'id' => $this->mahasiswa->id,
                'nama' => $this->mahasiswa->nama,
                'nim' => $this->mahasiswa->nim,
                'fakultas' => $this->mahasiswa->fakultas,
                'program_studi' => $this->mahasiswa->program_studi,
                'semester' => $this->mahasiswa->semester,
                'ipk' => $this->mahasiswa->ipk,
            ]),
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->status?->label() ?? null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'verification_notes' => $this->verification_notes,
            'values' => $this->whenLoaded('values'),
            'documents' => $this->whenLoaded('documents'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
