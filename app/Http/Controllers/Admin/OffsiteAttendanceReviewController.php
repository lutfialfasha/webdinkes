<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OffsiteAttendance;
use App\Models\OffsiteAttendanceAttachment;
use App\Services\PrivateFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OffsiteAttendanceReviewController extends Controller
{
    /**
     * Menampilkan pengajuan tugas luar mahasiswa di bawah Pembimbing Utama.
     */
    public function index(Request $request): View
    {
        $offsiteAttendances = $this->attendancesForAdmin($request)
            ->with([
                'internship.student:id,name,email',
                'attachments',
                'reviewer:id,name',
            ])
            ->orderByRaw("
                CASE
                    WHEN status = 'pending_review' THEN 0
                    ELSE 1
                END
            ")
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('dashboard.admin.offsite-attendance.index', [
            'offsiteAttendances' => $offsiteAttendances,
        ]);
    }

    /**
     * Menampilkan detail pengajuan beserta foto dokumentasi.
     */
    public function show(
        Request $request,
        int $offsiteAttendanceId
    ): View {
        $offsiteAttendance = $this->attendancesForAdmin($request)
            ->with([
                'internship.student:id,name,email',
                'internship.primarySupervisor:id,name,role',
                'attachments',
                'reviewer:id,name',
            ])
            ->whereKey($offsiteAttendanceId)
            ->firstOrFail();

        return view('dashboard.admin.offsite-attendance.show', [
            'offsiteAttendance' => $offsiteAttendance,
        ]);
    }

    /**
     * Mengunduh foto dokumentasi secara privat.
     */
    public function downloadAttachment(
        Request $request,
        int $offsiteAttendanceId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $attachment = OffsiteAttendanceAttachment::query()
            ->whereKey($attachmentId)
            ->where('offsite_attendance_id', $offsiteAttendanceId)
            ->whereHas(
                'offsiteAttendance.internship',
                function (Builder $query) use ($request): void {
                    $query->where(
                        'primary_supervisor_id',
                        $request->user('web')->id
                    );
                }
            )
            ->firstOrFail();

        return $privateFiles->download(
            $attachment->storage_path,
            $attachment->original_filename,
            'dokumentasi-tugas-luar',
            'Foto dokumentasi tidak ditemukan.'
        );
    }

    /**
     * Menampilkan pratinjau foto dokumentasi secara privat.
     */
    public function previewAttachment(
        Request $request,
        int $offsiteAttendanceId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $attachment = OffsiteAttendanceAttachment::query()
            ->whereKey($attachmentId)
            ->where('offsite_attendance_id', $offsiteAttendanceId)
            ->whereHas(
                'offsiteAttendance.internship',
                function (Builder $query) use ($request): void {
                    $query->where(
                        'primary_supervisor_id',
                        $request->user('web')->id
                    );
                }
            )
            ->firstOrFail();

        return $privateFiles->previewImage(
            $attachment->storage_path,
            $attachment->mime_type,
            $attachment->original_filename,
            ['image/jpeg', 'image/png', 'image/webp'],
            'Foto dokumentasi tidak ditemukan.'
        );
    }

    /**
     * Menyetujui atau menolak pengajuan tugas luar.
     */
    public function decide(
        Request $request,
        int $offsiteAttendanceId
    ): RedirectResponse {
        $values = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reviewer_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'reviewer_note.max' => 'Catatan verifikasi maksimal 2.000 karakter.',
        ]);

        $decision = $values['decision'];
        $reviewerNote = trim($values['reviewer_note'] ?? '');

        if ($decision === 'rejected' && $reviewerNote === '') {
            throw ValidationException::withMessages([
                'reviewer_note' => 'Catatan wajib diisi apabila pengajuan ditolak.',
            ]);
        }

        $adminId = (int) $request->user('web')->getKey();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        DB::transaction(function () use (
            $offsiteAttendanceId,
            $adminId,
            $timezone,
            $decision,
            $reviewerNote
        ): void {
            $offsiteAttendance = OffsiteAttendance::query()
                ->whereKey($offsiteAttendanceId)
                ->whereHas(
                    'internship',
                    fn (Builder $query) => $query->where(
                        'primary_supervisor_id',
                        $adminId
                    )
                )
                ->with('attachments')
                ->lockForUpdate()
                ->firstOrFail();

            if ($offsiteAttendance->status !== 'pending_review') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini tidak sedang menunggu verifikasi atau sudah pernah diproses.',
                ]);
            }

            if ($offsiteAttendance->check_out_at === null) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan tidak dapat diverifikasi karena Check-Out belum tercatat.',
                ]);
            }

            if ($offsiteAttendance->attachments->isEmpty()) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan tidak dapat diverifikasi karena belum memiliki foto dokumentasi.',
                ]);
            }

            $offsiteAttendance->update([
                'status' => $decision,
                'reviewer_id' => $adminId,
                'reviewer_note' => $reviewerNote !== ''
                    ? $reviewerNote
                    : null,
                'reviewed_at' => now($timezone),
            ]);
        }, attempts: 3);

        $message = $decision === 'approved'
            ? 'Absensi tugas luar berhasil disetujui.'
            : 'Absensi tugas luar berhasil ditolak.';

        return to_route(
            'dashboard.admin.offsite-attendance.show',
            $offsiteAttendanceId
        )->with('status', $message);
    }

    /**
     * Query dasar dengan pembatasan kepemilikan Pembimbing Utama.
     */
    private function attendancesForAdmin(Request $request): Builder
    {
        return OffsiteAttendance::query()
            ->whereHas(
                'internship',
                fn (Builder $query) => $query->where(
                    'primary_supervisor_id',
                    $request->user('web')->id
                )
            );
    }
}
