<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewDailyReportDecision;
use App\Models\DailyReport;
use App\Models\ReportAttachment;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupervisorDailyReportController extends Controller
{
    /**
     * Menampilkan laporan mahasiswa yang ditugaskan
     * kepada Pengawas Bidang yang sedang login.
     */
    public function index(Request $request): View
    {
        $baseQuery = $this->visibleReportsQuery($request);

        $totalReports = (clone $baseQuery)->count();

        $pendingReports = (clone $baseQuery)
            ->where('status', 'pending_review')
            ->count();

        $approvedReports = (clone $baseQuery)
            ->where('status', 'approved')
            ->count();

        $revisionReports = (clone $baseQuery)
            ->where('status', 'revision_requested')
            ->count();

        $dailyReports = (clone $baseQuery)
            ->with([
                'internship:id,student_id,field_supervisor_id,unit_name',
                'internship.student:id,name,email',
                'versions' => fn ($query) => $query
                    ->orderByDesc('version_number'),
                'versions.author:id,name',
                'versions.reviews.reviewer:id,name',
            ])
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('dashboard.supervisor.daily-reports.index', [
            'dailyReports' => $dailyReports,
            'totalReports' => $totalReports,
            'pendingReports' => $pendingReports,
            'approvedReports' => $approvedReports,
            'revisionReports' => $revisionReports,
        ]);
    }

    /**
     * Menampilkan detail laporan dan seluruh riwayat versinya.
     */
    public function show(
        Request $request,
        int $dailyReportId
    ): View {
        $dailyReport = $this->visibleReportsQuery($request)
            ->with([
                'internship:id,student_id,field_supervisor_id,unit_name,start_date,end_date',
                'internship.student:id,name,email',
                'versions' => fn ($query) => $query
                    ->orderByDesc('version_number'),
                'versions.author:id,name',
                'versions.attachments',
                'versions.reviews.reviewer:id,name',
            ])
            ->findOrFail($dailyReportId);

        return view('dashboard.supervisor.daily-reports.show', [
            'dailyReport' => $dailyReport,
        ]);
    }

    /**
     * Mengunduh lampiran secara privat.
     */
    public function downloadAttachment(
        Request $request,
        int $dailyReportId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $supervisorId = $request->user('web')->id;

        $attachment = ReportAttachment::query()
            ->whereKey($attachmentId)
            ->whereHas(
                'reportVersion.dailyReport',
                function ($query) use (
                    $dailyReportId,
                    $supervisorId
                ): void {
                    $query->where('id', $dailyReportId)
                        ->whereHas(
                            'internship',
                            function ($internshipQuery) use ($supervisorId): void {
                                $internshipQuery->where(
                                    'field_supervisor_id',
                                    $supervisorId
                                );
                            }
                        );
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

    /**
     * Menampilkan foto lampiran langsung di browser secara privat.
     */
    public function previewAttachment(
        Request $request,
        int $dailyReportId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $supervisorId = $request->user('web')->id;

        $attachment = ReportAttachment::query()
            ->whereKey($attachmentId)
            ->whereHas(
                'reportVersion.dailyReport',
                function ($query) use (
                    $dailyReportId,
                    $supervisorId
                ): void {
                    $query->where('id', $dailyReportId)
                        ->whereHas(
                            'internship',
                            function ($internshipQuery) use ($supervisorId): void {
                                $internshipQuery->where(
                                    'field_supervisor_id',
                                    $supervisorId
                                );
                            }
                        );
                }
            )
            ->firstOrFail();

        // Hanya gambar JPEG dan PNG yang boleh ditampilkan langsung.
        abort_unless(
            in_array(
                strtolower((string) $attachment->mime_type),
                ['image/jpeg', 'image/png'],
                true
            ),
            404
        );

        return $privateFiles->previewImage(
            $attachment->storage_path,
            $attachment->mime_type,
            $attachment->original_filename,
            ['image/jpeg', 'image/png'],
            'Foto lampiran tidak ditemukan.'
        );
    }

    /**
     * Memutuskan versi laporan terbaru.
     */
    public function decide(
        ReviewDailyReportDecision $request,
        int $dailyReportId
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use (
            $request,
            $dailyReportId,
            $data
        ): void {
            // Pengawas hanya dapat mengakses laporan
            // dari periode magang yang ditugaskan kepadanya.
            $dailyReport = $this->visibleReportsQuery($request)
                ->lockForUpdate()
                ->findOrFail($dailyReportId);

            // Hanya laporan yang menunggu pemeriksaan
            // yang dapat diberikan keputusan.
            if ($dailyReport->status !== 'pending_review') {
                throw ValidationException::withMessages([
                    'decision' => 'Laporan ini sudah diproses atau tidak sedang menunggu pemeriksaan.',
                ]);
            }

            // Ambil versi terbaru dengan penguncian.
            $latestVersion = $dailyReport->versions()
                ->orderByDesc('version_number')
                ->lockForUpdate()
                ->firstOrFail();

            // Satu versi hanya boleh mempunyai satu keputusan.
            if ($latestVersion->reviews()->exists()) {
                throw ValidationException::withMessages([
                    'decision' => 'Versi laporan ini sudah memiliki hasil pemeriksaan.',
                ]);
            }

            $reviewedAt = now(
                (string) config('app.timezone', 'Asia/Makassar')
            );

            // Simpan keputusan sebagai riwayat pemeriksaan versi.
            $latestVersion->reviews()->create([
                'reviewer_id' => $request->user('web')->id,
                'decision' => $data['decision'],
                'note' => $data['reviewer_note'] ?? null,
                'reviewed_at' => $reviewedAt,
            ]);

            // Status laporan mengikuti keputusan versi terbaru.
            $dailyReport->update([
                'status' => $data['decision'],
            ]);
        }, 3);

        return to_route(
            'dashboard.supervisor.daily-reports.show',
            [
                'dailyReportId' => $dailyReportId,
            ]
        )->with(
            'status',
            'Hasil pemeriksaan laporan berhasil disimpan.'
        );
    }

    /**
     * Query dasar untuk membatasi laporan berdasarkan penugasan.
     */
    private function visibleReportsQuery(Request $request): Builder
    {
        $supervisorId = $request->user('web')->id;

        return DailyReport::query()
            ->whereHas('internship', function ($query) use ($supervisorId): void {
                $query->where('field_supervisor_id', $supervisorId);
            });
    }
}
