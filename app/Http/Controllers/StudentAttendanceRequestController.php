<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentAttendanceRequest;
use App\Models\AttendanceRequest;
use App\Models\Internship;
use App\Services\PrivateFileService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class StudentAttendanceRequestController extends Controller
{
    /**
     * Menampilkan riwayat pengajuan milik mahasiswa.
     */
    public function index(Request $request): View
    {
        $student = $request->user('web');

        $attendanceRequests = AttendanceRequest::query()
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            })
            ->with([
                'internship:id,unit_name,start_date,end_date',
                'attendanceRecord:id,attendance_date',
                'reviewer:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.student.attendance-requests.index', [
            'student' => $student,
            'attendanceRequests' => $attendanceRequests,
        ]);
    }

    /**
     * Menampilkan formulir pengajuan.
     */
    public function create(Request $request): View
    {
        return view('dashboard.student.attendance-requests.create', [
            'student' => $request->user('web'),
        ]);
    }

    /**
     * Menyimpan pengajuan mahasiswa.
     */
    public function store(StoreStudentAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $requestType = $data['request_type'];

        // Menentukan tanggal berdasarkan jenis pengajuan.
        if ($requestType === 'correction') {
            $startDate = CarbonImmutable::parse(
                $data['request_date'],
                $timezone
            );

            $endDate = $startDate;
        } else {
            $startDate = CarbonImmutable::parse(
                $data['start_date'],
                $timezone
            );

            $endDate = CarbonImmutable::parse(
                $data['end_date'],
                $timezone
            );
        }

        // Sistem mencari periode magang yang mencakup tanggal pengajuan.
        $matchingInternships = $student->internshipsAsStudent()
            ->whereDate('start_date', '<=', $startDate->toDateString())
            ->whereDate('end_date', '>=', $endDate->toDateString())
            ->with('fieldSupervisor:id,name,role,is_active')
            ->get();

        $dateField = $requestType === 'correction'
            ? 'request_date'
            : 'start_date';

        if ($matchingInternships->isEmpty()) {
            throw ValidationException::withMessages([
                $dateField => 'Tanggal pengajuan harus berada dalam periode magang Anda.',
            ]);
        }

        // Hindari pengajuan masuk ke periode yang ambigu.
        if ($matchingInternships->count() > 1) {
            throw ValidationException::withMessages([
                $dateField => 'Tanggal pengajuan cocok dengan lebih dari satu periode magang. Silakan hubungi Admin untuk memeriksa penempatan Anda.',
            ]);
        }

        $internship = $matchingInternships->sole();
        $supervisor = $internship->fieldSupervisor;

        // Pastikan periode mempunyai Pengawas Bidang yang aktif.
        if (
            $supervisor === null
            || $supervisor->role !== 'supervisor'
            || ! $supervisor->is_active
        ) {
            throw ValidationException::withMessages([
                'request_type' => 'Periode magang belum memiliki Pengawas Bidang yang aktif. Silakan hubungi Admin.',
            ]);
        }

        $file = $request->file('evidence');
        $evidencePath = null;

        try {
            // Simpan bukti pada disk privat.
            if ($file !== null) {
                $evidencePath = $file->store(
                    'attendance-requests',
                    'private'
                );

                if ($evidencePath === false) {
                    throw new RuntimeException(
                        'Bukti pengajuan gagal disimpan.'
                    );
                }
            }

            DB::transaction(function () use (
                $data,
                $requestType,
                $student,
                $internship,
                $dateField,
                $startDate,
                $endDate,
                $file,
                $evidencePath
            ): void {
                // Kunci periode magang agar pemeriksaan duplikasi aman dari race condition.
                $lockedInternship = Internship::query()
                    ->whereKey($internship->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Cegah pengajuan sejenis yang masih menunggu pemeriksaan
                // untuk tanggal yang saling bertumpang tindih.
                $duplicateRequest = $lockedInternship->attendanceRequests()
                    ->where('request_type', $requestType)
                    ->where('status', 'pending')
                    ->whereDate('start_date', '<=', $endDate->toDateString())
                    ->whereDate('end_date', '>=', $startDate->toDateString())
                    ->lockForUpdate()
                    ->exists();

                if ($duplicateRequest) {
                    throw ValidationException::withMessages([
                        $dateField => 'Sudah ada pengajuan sejenis untuk tanggal tersebut yang masih menunggu pemeriksaan.',
                    ]);
                }

                // Untuk sanggah, sistem otomatis menghubungkan catatan absensi
                // apabila memang terdapat catatan pada tanggal tersebut.
                $attendanceRecord = null;

                if ($requestType === 'correction') {
                    $attendanceRecord = $lockedInternship->attendanceRecords()
                        ->whereDate('attendance_date', $startDate->toDateString())
                        ->first();
                }

                AttendanceRequest::create([
                    'internship_id' => $lockedInternship->id,

                    'attendance_record_id' => $attendanceRecord?->id,

                    'request_type' => $requestType,

                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),

                    'requested_check_in_at' => $requestType === 'correction'
                        ? ($data['requested_check_in_at'] ?? null)
                        : null,

                    'requested_check_out_at' => $requestType === 'correction'
                        ? ($data['requested_check_out_at'] ?? null)
                        : null,

                    'reason' => $data['reason'],

                    'evidence_path' => $evidencePath,

                    'evidence_original_name' => $file !== null
                        ? PrivateFileService::sanitizeFilename($file->getClientOriginalName(), 'bukti-pengajuan')
                        : null,

                    'evidence_mime_type' => $file?->getMimeType(),

                    'evidence_size_bytes' => $file?->getSize(),
                ]);
            }, attempts: 3);
        } catch (Throwable $exception) {
            // Jika penyimpanan database gagal, hapus file yang sudah diunggah.
            if ($evidencePath !== null) {
                Storage::disk('private')->delete($evidencePath);
            }

            throw $exception;
        }

        return to_route('dashboard.student.attendance-requests.index')
            ->with(
                'status',
                'Pengajuan berhasil dikirim dan menunggu pemeriksaan Pengawas Bidang.'
            );
    }
}
