<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewAttendanceRequestDecision;
use App\Models\AttendanceRequest;
use App\Services\PrivateFileService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupervisorAttendanceRequestController extends Controller
{
    /**
     * Daftar pengajuan hanya untuk mahasiswa yang ditugaskan
     * kepada Pengawas Bidang yang sedang login.
     */
    public function index(Request $request): View
    {
        $attendanceRequests = $this->visibleRequestsQuery($request)
            ->with([
                'internship:id,student_id,field_supervisor_id,unit_name,start_date,end_date',
                'internship.student:id,name,email',
                'attendanceRecord:id,attendance_date',
                'reviewer:id,name',
            ])
            ->orderByDesc('created_at')
            ->paginate(15);

        $totalRequests = (clone $this->visibleRequestsQuery($request))
            ->count();

        $pendingRequests = (clone $this->visibleRequestsQuery($request))
            ->where('status', 'pending')
            ->count();

        $approvedRequests = (clone $this->visibleRequestsQuery($request))
            ->where('status', 'approved')
            ->count();

        $rejectedRequests = (clone $this->visibleRequestsQuery($request))
            ->where('status', 'rejected')
            ->count();

        return view('dashboard.supervisor.attendance-requests.index', [
            'attendanceRequests' => $attendanceRequests,
            'totalRequests' => $totalRequests,
            'pendingRequests' => $pendingRequests,
            'approvedRequests' => $approvedRequests,
            'rejectedRequests' => $rejectedRequests,
        ]);
    }

    /**
     * Menampilkan detail pengajuan.
     */
    public function show(
        Request $request,
        int $attendanceRequestId
    ): View {
        $attendanceRequest = $this->visibleRequestsQuery($request)
            ->with([
                'internship:id,student_id,field_supervisor_id,unit_name,start_date,end_date',
                'internship.student:id,name,email',
                'attendanceRecord',
                'reviewer:id,name',
            ])
            ->findOrFail($attendanceRequestId);

        return view('dashboard.supervisor.attendance-requests.show', [
            'attendanceRequest' => $attendanceRequest,
        ]);
    }

    /**
     * Membuka atau mengunduh bukti pengajuan secara privat.
     */
    public function downloadEvidence(
        Request $request,
        int $attendanceRequestId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $attendanceRequest = $this->visibleRequestsQuery($request)
            ->findOrFail($attendanceRequestId);

        return $privateFiles->download(
            $attendanceRequest->evidence_path,
            $attendanceRequest->evidence_original_name,
            'bukti-pengajuan',
            'Bukti pengajuan tidak ditemukan.'
        );
    }

    /**
     * Memberikan keputusan terhadap pengajuan.
     */
    public function decide(
        ReviewAttendanceRequestDecision $request,
        int $attendanceRequestId
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use (
            $request,
            $attendanceRequestId,
            $data
        ): void {
            // Ambil pengajuan dengan penguncian agar tidak diputuskan
            // secara bersamaan oleh beberapa proses.
            $attendanceRequest = $this->visibleRequestsQuery($request)
                ->lockForUpdate()
                ->findOrFail($attendanceRequestId);

            // Pengajuan yang sudah diputuskan tidak boleh diproses ulang.
            if ($attendanceRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini sudah memiliki keputusan dan tidak dapat diproses kembali.',
                ]);
            }

            $attendanceRequest->status = $data['decision'];
            $attendanceRequest->reviewer_id = $request->user('web')->id;
            $attendanceRequest->reviewer_note =
                $data['reviewer_note'] ?? null;
            $attendanceRequest->reviewed_at = now(
                (string) config('app.timezone', 'Asia/Makassar')
            );

            $attendanceRequest->save();
        });

        return to_route('dashboard.supervisor.attendance-requests.show', [
            'attendanceRequestId' => $attendanceRequestId,
        ])->with(
            'status',
            'Keputusan pengajuan berhasil disimpan.'
        );
    }

    /**
     * Query dasar untuk membatasi pengajuan berdasarkan Pengawas.
     */
    private function visibleRequestsQuery(Request $request): Builder
    {
        $supervisorId = $request->user('web')->id;

        return AttendanceRequest::query()
            ->whereHas('internship', function ($query) use ($supervisorId): void {
                $query->where('field_supervisor_id', $supervisorId);
            });
    }
}
