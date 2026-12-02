<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MahasiswaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'nama_pt' => $this->nama_pt,
            'nim' => $this->nim,
            'alamat' => $this->alamat,
            'telp' => $this->telp,
            'ipk' => (float) $this->ipk,
            'penghasilan_ortu' => (int) $this->penghasilan_ortu,
            'score' => $this->whenLoaded('score', function (): ?array {
                if ($this->score === null) {
                    return null;
                }

                return [
                    'score' => (float) $this->score->score,
                    'calculated_at' => $this->score->calculated_at?->toIso8601String(),
                ];
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
