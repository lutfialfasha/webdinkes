<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceAppeal;
use App\Models\AttendanceAppealAttachment;
use App\Models\AttendanceCorrectionAudit;
use App\Models\AttendanceRecord;
use App\Services\PrivateFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceAppealReviewController extends Controller
{
    /**
     * Menampilkan pengajuan sanggah dari mahasiswa
     * yang berada di bawah Pembimbing Utama login.
     */
    public function index(Request $request): View
    {
        $appeals = $this->appealsForAdmin($request)
            ->with([
                'internship.student:id,name,email',
                'attachments',
                'reviewer:id,name',
            ])
            ->orderByRaw("
                CASE
                    WHEN status = 'pending' THEN 0
                    ELSE 1
                END
            ")
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('dashboard.admin.attendance-appeals.index', [
            'appeals' => $appeals,
        ]);
    }

    /**
     * Menampilkan detail pengajuan dan bukti foto.
     */
    public function show(
        Request $request,
        int $attendanceAppealId
    ): View {
        $appeal = $this->appealsForAdmin($request)
            ->with([
                'internship.student:id,name,email',
                'internship.primarySupervisor:id,name,role',
                'attendanceRecord:id,attendance_date,status,check_in_at,check_out_at',
                'attachments',
                'reviewer:id,name',
            ])
            ->whereKey($attendanceAppealId)
            ->firstOrFail();

        return view('dashboard.admin.attendance-appeals.show', [
            'appeal' => $appeal,
        ]);
    }

    /**
     * Mengunduh foto bukti secara privat.
     */
    public function downloadAttachment(
        Request $request,
        int $attendanceAppealId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $attachment = AttendanceAppealAttachment::query()
            ->whereKey($attachmentId)
            ->where('attendance_appeal_id', $attendanceAppealId)
            ->whereHas(
                'attendanceAppeal.internship',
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
            'bukti-sanggah',
            'Foto bukti tidak ditemukan.'
        );
    }

    /**
     * Menampilkan pratinjau foto secara privat.
     */
    public function previewAttachment(
        Request $request,
        int $attendanceAppealId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $attachment = AttendanceAppealAttachment::query()
            ->whereKey($attachmentId)
            ->where('attendance_appeal_id', $attendanceAppealId)
            ->whereHas(
                'attendanceAppeal.internship',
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
            'Foto bukti tidak ditemukan.'
        );
    }

    /**
     * Menyetujui atau menolak pengajuan sanggah.
     */
    public function decide(
        Request $request,
        int $attendanceAppealId
    ): RedirectResponse {
        $values = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reviewer_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'decision.required' => 'Keputusan pemeriksaan wajib dipilih.',
            'decision.in' => 'Keputusan pemeriksaan tidak valid.',
            'reviewer_note.max' => 'Catatan pemeriksaan maksimal 2.000 karakter.',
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
            $attendanceAppealId,
            $adminId,
            $timezone,
            $decision,
            $reviewerNote
        ): void {
            $appeal = AttendanceAppeal::query()
                ->whereKey($attendanceAppealId)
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

            if ($appeal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini tidak sedang menunggu pemeriksaan atau sudah pernah diproses.',
                ]);
            }

            if ($appeal->attachments->isEmpty()) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan tidak dapat diproses karena belum memiliki foto bukti.',
                ]);
            }

            if ($decision === 'approved') {
                $record = AttendanceRecord::query()
                    ->where('internship_id', $appeal->internship_id)
                    ->whereDate('attendance_date', $appeal->attendance_date->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($record === null) {
                    $beforeValues = ['exists' => false, 'status' => null];
                    $record = new AttendanceRecord;
                    $record->internship_id = $appeal->internship_id;
                    $record->attendance_date = $appeal->attendance_date->toDateString();
                    $record->status = 'appeal_approved';
                    $record->save();
                } else {
                    $beforeValues = ['exists' => true, 'status' => $record->status];

                    // Pertahankan catatan GPS dan waktu asli; perbarui status resmi jika belum selesai.
                    if ($record->status !== 'completed') {
                        $record->status = 'appeal_approved';
                        $record->save();
                    }
                }

                $appeal->attendance_record_id = $record->id;

                $audit = new AttendanceCorrectionAudit;
                $audit->attendance_record_id = $record->id;
                $audit->actor_admin_id = $adminId;
                $audit->action_type = 'appeal_approved';
                $audit->before_values = $beforeValues;
                $audit->after_values = [
                    'exists' => true,
                    'status' => $record->status,
                    'attendance_appeal_id' => $appeal->id,
                ];
                $audit->reason = $reviewerNote !== ''
                    ? 'Sanggah disetujui: '.$reviewerNote
                    : 'Sanggah absensi disetujui untuk tanggal '.$appeal->attendance_date->format('d/m/Y').'.';
                $audit->created_at = now($timezone);

                if (! $audit->save()) {
                    throw new RuntimeException('Audit persetujuan sanggah gagal disimpan.');
                }
            }

            $appeal->status = $decision;
            $appeal->reviewer_id = $adminId;
            $appeal->reviewer_note = $reviewerNote !== ''
                ? $reviewerNote
                : null;
            $appeal->reviewed_at = now($timezone);
            $appeal->save();
        }, attempts: 3);

        $message = $decision === 'approved'
            ? 'Pengajuan sanggah absensi berhasil disetujui.'
            : 'Pengajuan sanggah absensi berhasil ditolak.';

        return to_route(
            'dashboard.admin.attendance-appeals.show',
            $attendanceAppealId
        )->with('status', $message);
    }

    /**
     * Query dasar untuk membatasi akses berdasarkan Pembimbing Utama.
     */
    private function appealsForAdmin(Request $request): Builder
    {
        return AttendanceAppeal::query()
            ->whereHas(
                'internship',
                fn (Builder $query) => $query->where(
                    'primary_supervisor_id',
                    $request->user('web')->id
                )
            );
    }
}
