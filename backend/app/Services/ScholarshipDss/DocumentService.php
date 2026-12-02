<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Document management: upload aman (private disk) + verifikasi berjenjang
 * dengan history di scholarship_document_verifications.
 */
final class DocumentService
{
    private const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private const MAX_SIZE = 5 * 1024 * 1024; // 5 MB

    public function __construct(private readonly AuditTrailService $audit) {}

    public function upload(ScholarshipApplication $application, string $documentType, UploadedFile $file): ScholarshipDocument
    {
        if (! in_array($application->status, [
            ApplicationStatus::Draft->value,
            ApplicationStatus::RevisionRequired->value,
            ApplicationStatus::Submitted->value,
        ], true)) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen tidak dapat diunggah pada status aplikasi ini.',
            ]);
        }

        if (! in_array($file->getMimeType(), self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'document' => 'Tipe file tidak didukung. Gunakan PDF, JPG, PNG, WEBP, atau DOC/DOCX.',
            ]);
        }

        if ($file->getSize() > self::MAX_SIZE) {
            throw ValidationException::withMessages(['document' => 'Ukuran file maksimal 5 MB.']);
        }

        // Ganti dokumen lama dengan tipe sama (re-upload saat revisi).
        $existing = $application->documents()->where('document_type', $documentType)->get();
        foreach ($existing as $old) {
            Storage::disk('local')->delete($old->file_path);
            $old->delete();
        }

        $path = $file->storeAs(
            "scholarship-documents/{$application->id}",
            $documentType.'-'.uniqid().'.'.$file->getClientOriginalExtension(),
            'local',
        );

        $document = $application->documents()->create([
            'document_type' => $documentType,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'status' => DocumentStatus::Pending->value,
        ]);

        $document->verifications()->create([
            'status' => DocumentStatus::Pending->value,
            'notes' => 'Dokumen diunggah.',
            'verified_by' => auth()->id(),
        ]);

        $this->audit->log('document.uploaded', $document, null, [
            'type' => $documentType,
            'name' => $document->original_name,
        ]);

        return $document;
    }

    public function verify(ScholarshipDocument $document, string $status, ?string $notes = null, ?string $rejectionReason = null): ScholarshipDocument
    {
        $target = DocumentStatus::tryFrom($status);
        if ($target === null || ! in_array($target, [DocumentStatus::Verified, DocumentStatus::Rejected, DocumentStatus::UnderReview], true)) {
            throw ValidationException::withMessages(['status' => 'Status verifikasi tidak valid.']);
        }

        if ($target === DocumentStatus::Rejected && blank($rejectionReason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        $before = $document->getAttributes();

        $document->update([
            'status' => $target->value,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'notes' => $notes,
            'rejection_reason' => $target === DocumentStatus::Rejected ? $rejectionReason : null,
        ]);

        $document->verifications()->create([
            'status' => $target->value,
            'notes' => $notes,
            'verified_by' => auth()->id(),
        ]);

        $this->audit->log('document.verified', $document, $before, $document->fresh()->getAttributes(), $rejectionReason);

        return $document->fresh('verifications');
    }

    public function download(ScholarshipDocument $document): StreamedResponse
    {
        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $this->audit->log('document.downloaded', $document);

        return Storage::disk('local')->download(
            $document->file_path,
            $document->original_name,
        );
    }
}
