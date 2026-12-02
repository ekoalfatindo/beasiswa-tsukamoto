<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'nama_pt',
        'nim',
        'alamat',
        'telp',
        'ipk',
        'penghasilan_ortu',
        'fakultas',
        'program_studi',
        'semester',
    ];

    protected function casts(): array
    {
        return [
            'ipk' => 'decimal:2',
            'penghasilan_ortu' => 'integer',
        ];
    }

    public function score(): HasOne
    {
        return $this->hasOne(BeasiswaScore::class);
    }
}
