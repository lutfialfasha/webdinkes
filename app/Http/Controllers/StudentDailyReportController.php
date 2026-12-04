<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentDailyReportRequest;
use App\Models\DailyReport;
use App\Models\Internship;
use App\Models\ReportAttachment;
use App\Services\PrivateFileService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentDailyReportController extends Controller
{
    /**
     * Menampilkan seluruh laporan harian milik mahasiswa.
     */
    public function index(Request $request): View
    {
        $student = $request->user('web');

        $dailyReports = DailyReport::query()
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            })
            ->with([
                'internship:id,unit_name,student_id',
                'versions' => fn ($query) => $query
                    ->orderByDesc('version_number'),
                'versions.author:id,name',
                'versions.attachments',
                'versions.reviews.reviewer:id,name',
            ])
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.student.daily-reports.index', [
            'student' => $student,
            'dailyReports' => $dailyReports,
        ]);
    }

    /**
     * Menampilkan formulir pembuatan laporan.
     */
    public function create(Request $request): View
    {
        $student = $request->user('web');
        $dailyReport = null;

        // Jika ada ID laporan, formulir dibuka untuk revisi.
        $dailyReportId = $request->query('daily_report_id');

        if ($dailyReportId !== null) {
            $dailyReport = DailyReport::query()
                ->whereKey($dailyReportId)
                ->where('status', 'revision_requested')
                ->whereHas('internship', function ($query) use ($student): void {
                    $query->where('student_id', $student->id);
                })
                ->with([
                    'versions' => fn ($query) => $query
                        ->orderByDesc('version_number'),
                ])
                ->firstOrFail();
        }

        return view('dashboard.student.daily-reports.create', [
            'student' => $student,
            'dailyReport' => $dailyReport,
        ]);
    }

    /**
     * Menyimpan laporan baru atau versi revisi.
     */
    public function store(
        StoreStudentDailyReportRequest $request
    ): RedirectResponse {
        $data = $request->validated();
        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $reportDate = CarbonImmutable::parse(
            $data['report_date'],
            $timezone
        );

        // Cari periode magang mahasiswa yang mencakup tanggal laporan.
        $matchingInternships = $student->internshipsAsStudent()
            ->whereDate('start_date', '<=', $reportDate->toDateString())
            ->whereDate('end_date', '>=', $reportDate->toDateString())
            ->with('fieldSupervisor:id,name,role,is_active')
            ->get();

        if ($matchingInternships->isEmpty()) {
            throw ValidationException::withMessages([
                'report_date' => 'Tanggal laporan harus berada dalam periode magang Anda.',
            ]);
        }

        if ($matchingInternships->count() > 1) {
            throw ValidationException::withMessages([
                'report_date' => 'Tanggal laporan cocok dengan lebih dari satu periode magang. Silakan hubungi Admin.',
            ]);
        }

        $internship = $matchingInternships->sole();
        $supervisor = $internship->fieldSupervisor;

        // Setiap laporan harus memiliki Pengawas Bidang yang aktif.
        if (
            $supervisor === null
            || $supervisor->role !== 'supervisor'
            || ! $supervisor->is_active
        ) {
            throw ValidationException::withMessages([
                'report_date' => 'Periode magang belum memiliki Pengawas Bidang yang aktif. Silakan hubungi Admin.',
            ]);
        }

        $storedPaths = [];

        try {
            $dailyReport = DB::transaction(function () use (
                $data,
                $student,
                $internship,
                $reportDate,
                $timezone,
                &$storedPaths
            ): DailyReport {
                // Kunci baris internship untuk mencegah dua laporan
                // tanggal yang sama dibuat secara bersamaan.
                $lockedInternship = Internship::query()
                    ->whereKey($internship->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $dailyReport = $lockedInternship->dailyReports()
                    ->whereDate(
                        'report_date',
                        $reportDate->toDateString()
                    )
                    ->lockForUpdate()
                    ->first();

                // Jika form membawa ID laporan, pastikan ID tersebut
                // benar-benar milik tanggal dan periode magang ini.
                if (! empty($data['daily_report_id'])) {
                    if (
                        $dailyReport === null
                        || (int) $dailyReport->id !== (int) $data['daily_report_id']
                    ) {
                        throw ValidationException::withMessages([
                            'report_date' => 'Data laporan tidak sesuai dengan tanggal atau periode magang.',
                        ]);
                    }
                }

                if ($dailyReport !== null) {
                    // Hanya laporan yang diminta revisi yang boleh
                    // dikirim ulang sebagai versi baru.
                    if ($dailyReport->status !== 'revision_requested') {
                        $message = match ($dailyReport->status) {
                            'pending_review' => 'Laporan tanggal tersebut masih menunggu pemeriksaan.',
                            'approved' => 'Laporan tanggal tersebut sudah disetujui dan tidak dapat diubah.',
                            default => 'Laporan tanggal tersebut belum dapat dikirim ulang. Silakan hubungi Pengawas Bidang.',
                        };

                        throw ValidationException::withMessages([
                            'report_date' => $message,
                        ]);
                    }
                } else {
                    // Membuat satu data laporan untuk tanggal tersebut.
                    $dailyReport = $lockedInternship->dailyReports()->create([
                        'report_date' => $reportDate->toDateString(),
                        'status' => 'pending_review',
                    ]);
                }

                // Nomor versi dihitung otomatis berdasarkan versi sebelumnya.
                $nextVersionNumber = (int) $dailyReport->versions()
                    ->max('version_number') + 1;

                $reportVersion = $dailyReport->versions()->create([
                    'version_number' => $nextVersionNumber,
                    'author_id' => $student->id,
                    'activity_description' => $data['activity_description'],
                    'submitted_at' => CarbonImmutable::now($timezone),
                ]);

                // Simpan seluruh lampiran pada penyimpanan privat.
                foreach ($data['attachments'] ?? [] as $file) {
                    $storagePath = $file->store(
                        'daily-reports/'.$internship->id,
                        'private'
                    );

                    if ($storagePath === false) {
                        throw new RuntimeException(
                            'Lampiran laporan gagal disimpan.'
                        );
                    }

                    $storedPaths[] = $storagePath;

                    $reportVersion->attachments()->create([
                        'storage_path' => $storagePath,
                        'original_filename' => PrivateFileService::sanitizeFilename(
                            $file->getClientOriginalName(),
                            'lampiran-laporan'
                        ),
                        'mime_type' => $file->getMimeType(),
                        'file_size_bytes' => $file->getSize(),
                        'uploaded_at' => CarbonImmutable::now($timezone),
                    ]);
                }

                // Setiap versi baru kembali menunggu pemeriksaan.
                $dailyReport->update([
                    'status' => 'pending_review',
                ]);

                return $dailyReport;
            }, 3);
        } catch (Throwable $exception) {
            // Bersihkan file jika transaksi database gagal.
            if ($storedPaths !== []) {
                Storage::disk('private')->delete($storedPaths);
            }

            throw $exception;
        }

        return to_route(
            'dashboard.student.daily-reports.show',
            $dailyReport->id
        )->with(
            'status',
            'Laporan harian berhasil dikirim dan menunggu pemeriksaan Pengawas Bidang.'
        );
    }

    /**
     * Menampilkan detail laporan dan riwayat seluruh versinya.
     */
    public function show(
        Request $request,
        int $dailyReportId
    ): View {
        $student = $request->user('web');

        $dailyReport = DailyReport::query()
            ->whereKey($dailyReportId)
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            })
            ->with([
                'internship:id,unit_name,student_id',
                'versions' => fn ($query) => $query
                    ->orderByDesc('version_number'),
                'versions.author:id,name',
                'versions.attachments',
                'versions.reviews.reviewer:id,name',
            ])
            ->firstOrFail();

        return view('dashboard.student.daily-reports.show', [
            'student' => $student,
            'dailyReport' => $dailyReport,
        ]);
    }

    /**
     * Mengunduh lampiran laporan melalui akses privat.
     */
    public function downloadAttachment(
        Request $request,
        int $dailyReportId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $student = $request->user('web');

        $attachment = ReportAttachment::query()
            ->whereKey($attachmentId)
            ->whereHas(
                'reportVersion.dailyReport',
                function ($query) use (
                    $dailyReportId,
                    $student
                ): void {
                    $query->where('id', $dailyReportId)
                        ->whereHas('internship', function ($internshipQuery) use ($student): void {
                            $internshipQuery->where(
                                'student_id',
                                $student->id
                            );
                        });
                }
            )
            ->firstOrFail();

        return $privateFiles->download(
            $attachment->storage_path,
            $attachment->original_filename,
            'lampiran-laporan',
            'File lampiran tidak ditemukan.'
        );
    }
}
