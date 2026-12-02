<?php

declare(strict_types=1);

namespace App\Enums;

enum SchemeStatus: string
{
    case Draft = 'draft';
    case Configuration = 'configuration';
    case ReadyForSimulation = 'ready_for_simulation';
    case Simulation = 'simulation';
    case Approved = 'approved';
    case OpenRegistration = 'open_registration';
    case RegistrationClosed = 'registration_closed';
    case AdministrativeVerification = 'administrative_verification';
    case Assessment = 'assessment';
    case Ranking = 'ranking';
    case CommitteeReview = 'committee_review';
    case Finalized = 'finalized';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Configuration => 'Konfigurasi',
            self::ReadyForSimulation => 'Siap Simulasi',
            self::Simulation => 'Simulasi',
            self::Approved => 'Disetujui',
            self::OpenRegistration => 'Pendaftaran Dibuka',
            self::RegistrationClosed => 'Pendaftaran Ditutup',
            self::AdministrativeVerification => 'Verifikasi Administrasi',
            self::Assessment => 'Penilaian',
            self::Ranking => 'Peringkat',
            self::CommitteeReview => 'Review Komite',
            self::Finalized => 'Final',
            self::Published => 'Dipublikasikan',
        };
    }

    public function allowsAssessment(): bool
    {
        return in_array($this, [
            self::Approved,
            self::OpenRegistration,
            self::RegistrationClosed,
            self::AdministrativeVerification,
            self::Assessment,
            self::Ranking,
        ], true);
    }
}
