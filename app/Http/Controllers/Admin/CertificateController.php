<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateSetting;
use App\Models\Internship;
use App\Models\InternshipCertificate;
use App\Services\CertificateService;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CertificateController extends Controller
{
    public function index(CertificateService $certificates): View
    {
        $settings = CertificateSetting::current();

        $internships = Internship::query()
            ->with([
                'student:id,name,email',
                'application:id,institution_name',
                'evaluation:id,internship_id,status,final_score',
                'activeCertificate',
            ])
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->paginate(15);

        $internships->getCollection()->transform(function (Internship $internship) use ($certificates, $settings): Internship {
            $internship->setAttribute('certificate_eligibility', $certificates->evaluateEligibility($internship, $settings));

            return $internship;
        });

        return view('dashboard.admin.certificates.index', [
            'internships' => $internships,
            'settings' => $settings,
        ]);
    }

    public function settings(): View
    {
        return view('dashboard.admin.certificates.settings', [
            'settings' => CertificateSetting::current(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:255'],
            'institution_address' => ['nullable', 'string', 'max:500'],
            'number_prefix' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\/._-]+$/'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:255'],
            'signer_nip' => ['nullable', 'string', 'max:64'],
            'require_submitted_evaluation' => ['nullable', 'boolean'],
            'show_final_score' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_signature_image' => ['nullable', 'boolean'],
        ], [
            'institution_name.required' => 'Nama instansi wajib diisi.',
            'number_prefix.required' => 'Awalan nomor sertifikat wajib diisi.',
            'number_prefix.regex' => 'Awalan nomor sertifikat hanya boleh berisi huruf, angka, garis miring, titik, atau tanda hubung.',
            'logo.image' => 'Logo harus berupa file gambar.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'signature_image.image' => 'Gambar tanda tangan harus berupa file gambar.',
            'signature_image.mimes' => 'Gambar tanda tangan harus berformat PNG, JPG, atau JPEG.',
            'signature_image.max' => 'Ukuran gambar tanda tangan maksimal 2 MB.',
        ]);

        $newStoredPaths = [];
        $pathsToDeleteAfterCommit = [];

        try {
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('certificates/assets', 'private');
                if ($logoPath === false) {
                    throw new RuntimeException('Logo gagal disimpan.');
                }
                $newStoredPaths[] = $logoPath;
            }

            $signaturePath = null;
            if ($request->hasFile('signature_image')) {
                $signaturePath = $request->file('signature_image')->store('certificates/assets', 'private');
                if ($signaturePath === false) {
                    throw new RuntimeException('Gambar tanda tangan gagal disimpan.');
                }
                $newStoredPaths[] = $signaturePath;
            }

            DB::transaction(function () use (
                $request,
                $validated,
                $logoPath,
                $signaturePath,
                &$pathsToDeleteAfterCommit
            ): void {
                $setting = CertificateSetting::query()->orderBy('id')->lockForUpdate()->first() ?? new CertificateSetting;
                $setting->institution_name = trim($validated['institution_name']);
                $setting->institution_address = filled($validated['institution_address'] ?? null)
                    ? trim((string) $validated['institution_address'])
                    : null;
                $setting->number_prefix = trim($validated['number_prefix'], '/');
                $setting->signer_name = filled($validated['signer_name'] ?? null)
                    ? trim((string) $validated['signer_name'])
                    : null;
                $setting->signer_title = filled($validated['signer_title'] ?? null)
                    ? trim((string) $validated['signer_title'])
                    : null;
                $setting->signer_nip = filled($validated['signer_nip'] ?? null)
                    ? trim((string) $validated['signer_nip'])
                    : null;
                $setting->require_submitted_evaluation = $request->boolean('require_submitted_evaluation');
                $setting->show_final_score = $request->boolean('show_final_score');

                if ($logoPath !== null) {
                    if (PrivateFileService::isSafeStoragePath($setting->logo_path)) {
                        $pathsToDeleteAfterCommit[] = $setting->logo_path;
                    }
                    $setting->logo_path = $logoPath;
                } elseif ($request->boolean('remove_logo') && PrivateFileService::isSafeStoragePath($setting->logo_path)) {
                    $pathsToDeleteAfterCommit[] = $setting->logo_path;
                    $setting->logo_path = null;
                }

                if ($signaturePath !== null) {
                    if (PrivateFileService::isSafeStoragePath($setting->signature_image_path)) {
                        $pathsToDeleteAfterCommit[] = $setting->signature_image_path;
                    }
                    $setting->signature_image_path = $signaturePath;
                } elseif ($request->boolean('remove_signature_image') && PrivateFileService::isSafeStoragePath($setting->signature_image_path)) {
                    $pathsToDeleteAfterCommit[] = $setting->signature_image_path;
                    $setting->signature_image_path = null;
                }

                $setting->updated_by_id = $request->user('web')->id;
                $setting->save();
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($newStoredPaths !== []) {
                Storage::disk('private')->delete($newStoredPaths);
            }

            throw $exception;
        }

        if ($pathsToDeleteAfterCommit !== []) {
            Storage::disk('private')->delete($pathsToDeleteAfterCommit);
        }

        return to_route('dashboard.admin.certificates.settings')
            ->with('status', 'Pengaturan sertifikat magang berhasil disimpan.');
    }

    public function issue(
        Request $request,
        Internship $internship,
        CertificateService $certificates,
    ): RedirectResponse {
        $validated = $request->validate([
            'signer_name' => ['nullable', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:255'],
            'signer_nip' => ['nullable', 'string', 'max:64'],
        ]);

        $certificate = $certificates->issue(
            $internship,
            $request->user('web'),
            [
                'signer_name' => filled($validated['signer_name'] ?? null) ? $validated['signer_name'] : null,
                'signer_title' => filled($validated['signer_title'] ?? null) ? $validated['signer_title'] : null,
                'signer_nip' => filled($validated['signer_nip'] ?? null) ? $validated['signer_nip'] : null,
            ],
        );

        return to_route('dashboard.admin.internships.show', $internship)
            ->with('status', 'Sertifikat berhasil diterbitkan dengan nomor '.$certificate->certificate_number.'.');
    }

    public function reissue(
        Request $request,
        Internship $internship,
        CertificateService $certificates,
    ): RedirectResponse {
        $validated = $request->validate([
            'revoke_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:255'],
            'signer_nip' => ['nullable', 'string', 'max:64'],
        ], [
            'revoke_reason.required' => 'Alasan penerbitan ulang wajib diisi.',
            'revoke_reason.min' => 'Alasan penerbitan ulang minimal 5 karakter.',
        ]);

        $certificate = $certificates->issue(
            $internship,
            $request->user('web'),
            [
                'signer_name' => filled($validated['signer_name'] ?? null) ? $validated['signer_name'] : null,
                'signer_title' => filled($validated['signer_title'] ?? null) ? $validated['signer_title'] : null,
                'signer_nip' => filled($validated['signer_nip'] ?? null) ? $validated['signer_nip'] : null,
            ],
            true,
            $validated['revoke_reason'],
        );

        return to_route('dashboard.admin.internships.show', $internship)
            ->with('status', 'Sertifikat berhasil diterbitkan ulang dengan nomor '.$certificate->certificate_number.'.');
    }

    public function download(
        InternshipCertificate $certificate,
        CertificateService $certificates,
    ): StreamedResponse {
        return $certificates->streamDownload($certificate);
    }
}
