<?php

declare(strict_types=1);

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderVerification = 'under_verification';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Diajukan',
            self::UnderVerification => 'Dalam Verifikasi',
            self::RevisionRequired => 'Perlu Revisi',
            self::Approved => 'Terverifikasi',
            self::Rejected => 'Ditolak',
        };
    }
}
