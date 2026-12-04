<?php

namespace App\Services;

use App\Models\CertificateSetting;
use App\Models\Internship;
use App\Models\InternshipCertificate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CertificateService
{
    /**
     * Evaluate whether an internship meets all prerequisites to issue a certificate.
     *
     * @return array{eligible: bool, reasons: list<string>}
     */
    public function evaluateEligibility(Internship $internship, ?CertificateSetting $settings = null): array
    {
        $settings ??= CertificateSetting::current();
        $reasons = [];

        if ($internship->currentStatus() !== config('internships.statuses.completed.code')) {
            $reasons[] = 'Periode magang belum selesai.';
        }

        if (blank($internship->student?->name)) {
            $reasons[] = 'Nama mahasiswa belum tersedia.';
        }

        if (blank($internship->application?->institution_name)) {
            $reasons[] = 'Asal institusi pendidikan belum tersedia.';
        }

        if (blank($internship->unit_name)) {
            $reasons[] = 'Unit/bidang penempatan belum tersedia.';
        }

        if ($internship->start_date === null || $internship->end_date === null) {
            $reasons[] = 'Tanggal mulai atau selesai magang belum lengkap.';
        }

        if ($settings->require_submitted_evaluation) {
            if ($internship->evaluation?->status !== 'submitted' || $internship->evaluation->final_score === null) {
                $reasons[] = 'Evaluasi akhir magang belum dikirim oleh Pengawas Bidang.';
            }
        }

        return [
            'eligible' => $reasons === [],
            'reasons' => $reasons,
        ];
    }

    /**
     * Issue or reissue an internship certificate and store its PDF privately.
     *
     * @param  array{signer_name?: ?string, signer_title?: ?string, signer_nip?: ?string}  $overrides
     */
    public function issue(
        Internship $internship,
        User $admin,
        array $overrides = [],
        bool $reissue = false,
        ?string $revokeReason = null,
    ): InternshipCertificate {
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $storedPath = null;

        try {
            return DB::transaction(function () use (
                $internship,
                $admin,
                $overrides,
                $reissue,
                $revokeReason,
                $timezone,
                &$storedPath
            ): InternshipCertificate {
                $lockedInternship = Internship::query()
                    ->whereKey($internship->getKey())
                    ->with(['student:id,name,email', 'application:id,institution_name', 'evaluation'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $settings = CertificateSetting::query()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first() ?? CertificateSetting::current();

                $eligibility = $this->evaluateEligibility($lockedInternship, $settings);

                if (! $eligibility['eligible']) {
                    throw ValidationException::withMessages([
                        'certificate' => implode(' ', $eligibility['reasons']),
                    ]);
                }

                $signerName = trim((string) ($overrides['signer_name'] ?? $settings->signer_name ?? ''));
                $signerTitle = trim((string) ($overrides['signer_title'] ?? $settings->signer_title ?? ''));
                $signerNip = trim((string) ($overrides['signer_nip'] ?? $settings->signer_nip ?? ''));

                if ($signerName === '' || $signerTitle === '') {
                    throw ValidationException::withMessages([
                        'signer_name' => 'Nama dan jabatan penandatangan resmi wajib diisi terlebih dahulu pada Pengaturan Sertifikat atau formulir penerbitan.',
                    ]);
                }

                $now = CarbonImmutable::now($timezone);

                $existingActive = InternshipCertificate::query()
                    ->where('internship_id', $lockedInternship->id)
                    ->where('status', 'issued')
                    ->lockForUpdate()
                    ->first();

                if (! $reissue && $existingActive !== null) {
                    throw ValidationException::withMessages([
                        'certificate' => 'Sertifikat aktif untuk periode ini sudah diterbitkan. Gunakan fitur Terbitkan Ulang jika perlu mengganti.',
                    ]);
                }

                if ($reissue) {
                    if ($existingActive === null) {
                        throw ValidationException::withMessages([
                            'certificate' => 'Belum ada sertifikat aktif untuk diterbitkan ulang.',
                        ]);
                    }

                    $cleanReason = trim((string) $revokeReason);

                    if ($cleanReason === '') {
                        throw ValidationException::withMessages([
                            'revoke_reason' => 'Alasan penerbitan ulang wajib diisi.',
                        ]);
                    }

                    $existingActive->status = 'revoked';
                    $existingActive->active_internship_id = null;
                    $existingActive->revoked_by_id = $admin->id;
                    $existingActive->revoked_at = $now;
                    $existingActive->revoke_reason = $cleanReason;
                    $existingActive->save();
                }

                $year = (int) $now->format('Y');
                $maxSequence = InternshipCertificate::query()
                    ->where('certificate_year', $year)
                    ->lockForUpdate()
                    ->max('sequence_number');
                $nextSequence = ((int) $maxSequence) + 1;

                $prefix = trim((string) ($settings->number_prefix ?: 'SERTIFIKAT/MAGANG/DINKES-BJM'), '/');
                $certificateNumber = sprintf('%s/%04d/%d', $prefix, $nextSequence, $year);

                $finalScore = $lockedInternship->evaluation?->status === 'submitted'
                    ? $lockedInternship->evaluation->final_score
                    : null;

                $certificate = new InternshipCertificate;
                $certificate->internship_id = $lockedInternship->id;
                $certificate->active_internship_id = $lockedInternship->id;
                $certificate->certificate_year = $year;
                $certificate->sequence_number = $nextSequence;
                $certificate->certificate_number = $certificateNumber;
                $certificate->status = 'issued';
                $certificate->student_name = (string) $lockedInternship->student->name;
                $certificate->institution_name = (string) $lockedInternship->application->institution_name;
                $certificate->unit_name = (string) $lockedInternship->unit_name;
                $certificate->start_date = $lockedInternship->start_date;
                $certificate->end_date = $lockedInternship->end_date;
                $certificate->final_score = $finalScore;
                $certificate->show_final_score = (bool) $settings->show_final_score;
                $certificate->signer_name = $signerName;
                $certificate->signer_title = $signerTitle;
                $certificate->signer_nip = $signerNip !== '' ? $signerNip : null;
                $certificate->header_institution_name = (string) ($settings->institution_name ?: 'Dinas Kesehatan Kota Banjarmasin');
                $certificate->header_institution_address = $settings->institution_address;
                $certificate->issued_by_id = $admin->id;
                $certificate->issued_at = $now;

                $pdfBytes = $this->renderPdfBytes($certificate, $settings);
                $storagePath = sprintf(
                    'certificates/%d/%d-%04d-%s.pdf',
                    $lockedInternship->id,
                    $year,
                    $nextSequence,
                    Str::uuid()->toString()
                );

                if (! Storage::disk('private')->put($storagePath, $pdfBytes)) {
                    throw new RuntimeException('File PDF sertifikat gagal disimpan.');
                }

                $storedPath = $storagePath;
                $certificate->storage_path = $storagePath;
                $certificate->file_hash_sha256 = hash('sha256', $pdfBytes);
                $certificate->save();

                return $certificate;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('private')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function streamDownload(InternshipCertificate $certificate): StreamedResponse
    {
        if (! PrivateFileService::isSafeStoragePath($certificate->storage_path)) {
            abort(404, 'File sertifikat tidak ditemukan.');
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($certificate->storage_path)) {
            abort(404, 'File sertifikat tidak ditemukan.');
        }

        $safeStudentName = Str::slug($certificate->student_name, '-') ?: 'mahasiswa';
        $filename = sprintf('Sertifikat-Magang-%s-%d.pdf', $safeStudentName, $certificate->certificate_year);

        return $disk->download($certificate->storage_path, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function renderPdfBytes(InternshipCertificate $certificate, CertificateSetting $settings): string
    {
        $logoDataUri = $this->privateImageDataUri($settings->logo_path)
            ?? $this->publicLogoDataUri();
        $signatureDataUri = $this->privateImageDataUri($settings->signature_image_path);

        return Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $signatureDataUri,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->output();
    }

    private function publicLogoDataUri(): ?string
    {
        $defaultLogoPath = public_path('images/logo-banjarmasin.png');

        if (! is_file($defaultLogoPath) || ! is_readable($defaultLogoPath)) {
            return null;
        }

        $bytes = file_get_contents($defaultLogoPath);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bytes);
    }

    private function privateImageDataUri(?string $path): ?string
    {
        if (! PrivateFileService::isSafeStoragePath($path)) {
            return null;
        }

        $disk = Storage::disk('private');

        if (! $disk->exists($path)) {
            return null;
        }

        $mime = strtolower((string) $disk->mimeType($path));

        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        $bytes = $disk->get($path);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
