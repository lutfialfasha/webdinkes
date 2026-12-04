<?php

namespace App\Http\Controllers;

use App\Models\CertificateSetting;
use App\Models\Internship;
use App\Services\CertificateService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentCertificateController extends Controller
{
    public function index(Request $request, CertificateService $certificates): View
    {
        $student = $request->user('web');
        $settings = CertificateSetting::current();

        $internships = $student->internshipsAsStudent()
            ->with([
                'application:id,institution_name',
                'primarySupervisor:id,name',
                'evaluation' => fn ($query) => $query->where('status', 'submitted'),
                'activeCertificate',
            ])
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Internship $internship) use ($certificates, $settings): Internship {
                $internship->setAttribute('certificate_eligibility', $certificates->evaluateEligibility($internship, $settings));

                return $internship;
            });

        return view('dashboard.student.certificates.index', [
            'student' => $student,
            'internships' => $internships,
            'settings' => $settings,
        ]);
    }

    public function download(
        Request $request,
        int $internshipId,
        CertificateService $certificates,
    ): StreamedResponse {
        $student = $request->user('web');

        $internship = Internship::query()
            ->whereKey($internshipId)
            ->where('student_id', $student->id)
            ->with('activeCertificate')
            ->firstOrFail();

        if ($internship->currentStatus() !== config('internships.statuses.completed.code')) {
            abort(403, 'Sertifikat hanya tersedia setelah periode magang selesai.');
        }

        $certificate = $internship->activeCertificate;

        if ($certificate === null) {
            abort(404, 'Sertifikat untuk periode magang ini belum diterbitkan.');
        }

        return $certificates->streamDownload($certificate);
    }
}
