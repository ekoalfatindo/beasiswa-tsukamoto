<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BeasiswaScoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'score' => (float) $this->score,
            'rank' => $this->when(isset($this->rank), fn () => (int) $this->rank),
            'detail' => $this->detail,
            'calculated_at' => $this->calculated_at?->toIso8601String(),
            'mahasiswa' => $this->whenLoaded(
                'mahasiswa',
                fn () => MahasiswaResource::make($this->mahasiswa),
            ),
        ];
    }
}
