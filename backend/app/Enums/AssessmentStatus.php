<?php

declare(strict_types=1);

namespace App\Enums;

enum AssessmentStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Finalized = 'finalized';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Berjalan',
            self::Completed => 'Selesai',
            self::Finalized => 'Difinalisasi',
            self::Failed => 'Gagal',
        };
    }
}
