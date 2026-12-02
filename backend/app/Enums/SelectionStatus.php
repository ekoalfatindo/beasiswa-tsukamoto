<?php

declare(strict_types=1);

namespace App\Enums;

enum SelectionStatus: string
{
    case Recommended = 'recommended';
    case Reserve = 'reserve';
    case NotRecommended = 'not_recommended';
    case NoApplicableRule = 'no_applicable_rule';

    public function label(): string
    {
        return match ($this) {
            self::Recommended => 'Lolos',
            self::Reserve => 'Cadangan',
            self::NotRecommended => 'Tidak Lolos',
            self::NoApplicableRule => 'Tidak Ada Rule Aktif',
        };
    }
}
