<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Mahasiswa;
use Illuminate\Support\Facades\DB;

class MahasiswaService
{
    public function __construct(private readonly BeasiswaScoreService $scores) {}

    public function create(array $data): Mahasiswa
    {
        return DB::transaction(function () use ($data): Mahasiswa {
            $mahasiswa = Mahasiswa::create($data);
            $this->scores->recalculateFor($mahasiswa);

            return $mahasiswa->load('score');
        });
    }

    public function update(Mahasiswa $mahasiswa, array $data): Mahasiswa
    {
        return DB::transaction(function () use ($mahasiswa, $data): Mahasiswa {
            $mahasiswa->update($data);
            $this->scores->recalculateFor($mahasiswa);

            return $mahasiswa->load('score');
        });
    }

    public function delete(Mahasiswa $mahasiswa): void
    {
        $mahasiswa->delete();
    }
}
