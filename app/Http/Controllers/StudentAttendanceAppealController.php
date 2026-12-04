<?php

namespace App\Http\Controllers;

use App\Models\AttendanceAppeal;
use App\Models\AttendanceAppealAttachment;
use App\Models\Internship;
use App\Models\User;
use App\Services\PrivateFileService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class StudentAttendanceAppealController extends Controller
{
    /**
     * Menampilkan daftar sanggah absensi milik mahasiswa.
     */
    public function index(Request $request): View
    {
        $student = $request->user('web');

        $appeals = $this->appealsForStudent($student)
            ->with([
                'internship:id,unit_name,student_id',
                'reviewer:id,name',
                'attachments',
            ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.student.attendance-appeals.index', [
            'student' => $student,
            'appeals' => $appeals,
        ]);
    }

    /**
     * Menampilkan formulir pengajuan sanggah.
     */
    public function create(Request $request): View
    {
        return view('dashboard.student.attendance-appeals.create', [
            'student' => $request->user('web'),
        ]);
    }

    /**
     * Menyimpan pengajuan sanggah beserta foto bukti.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attendance_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'reason' => [
                'required',
                'string',
                'min:10',
                'max:5000',
            ],
            'attachments' => [
                'required',
                'array',
                'min:1',
            ],
            'attachments.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'attendance_date.required' => 'Tanggal absensi yang disanggah wajib dipilih.',
            'attendance_date.date_format' => 'Format tanggal pengajuan tidak valid.',
            'attendance_date.before_or_equal' => 'Tanggal sanggah tidak boleh melewati hari ini.',
            'reason.required' => 'Alasan sanggah wajib diisi.',
            'reason.min' => 'Alasan sanggah minimal 10 karakter.',
            'reason.max' => 'Alasan sanggah maksimal 5.000 karakter.',
            'attachments.required' => 'Minimal satu foto bukti wajib diunggah.',
            'attachments.min' => 'Minimal satu foto bukti wajib diunggah.',
            'attachments.*.image' => 'Semua bukti harus berupa gambar.',
            'attachments.*.mimes' => 'Format foto yang diperbolehkan adalah JPG, JPEG, PNG, atau WEBP.',
            'attachments.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        $attendanceDate = CarbonImmutable::parse(
            $data['attendance_date'],
            $timezone
        );

        // Cari periode magang mahasiswa yang mencakup tanggal sanggah.
        $matchingInternships = $student->internshipsAsStudent()
            ->whereDate('start_date', '<=', $attendanceDate->toDateString())
            ->whereDate('end_date', '>=', $attendanceDate->toDateString())
            ->with('primarySupervisor:id,name,role,is_active')
            ->get();

        if ($matchingInternships->isEmpty()) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Tanggal sanggah harus berada dalam periode magang Anda.',
            ]);
        }

        if ($matchingInternships->count() > 1) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Tanggal sanggah cocok dengan lebih dari satu periode magang. Silakan hubungi Admin.',
            ]);
        }

        $internship = $matchingInternships->sole();

        // Pastikan Pembimbing Utama adalah Admin yang aktif.
        $adminRole = array_search(
            'Admin Kepegawaian',
            config('roles.internal', []),
            true
        );

        $primarySupervisor = $internship->primarySupervisor;

        if (
            $primarySupervisor === null
            || ! is_string($adminRole)
            || $primarySupervisor->role !== $adminRole
            || ! $primarySupervisor->is_active
        ) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Periode magang belum memiliki Admin/Pembimbing Utama yang aktif. Silakan hubungi Admin.',
            ]);
        }

        $storedPaths = [];

        try {
            $appeal = DB::transaction(function () use (
                $student,
                $internship,
                $primarySupervisor,
                $attendanceDate,
                $data,
                $timezone,
                &$storedPaths
            ): AttendanceAppeal {
                // Kunci periode magang untuk mencegah pengajuan ganda bersamaan.
                $lockedInternship = Internship::query()
                    ->whereKey($internship->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pengajuan yang masih menunggu atau sudah disetujui
                // tidak boleh dibuat ulang untuk tanggal yang sama.
                $duplicateAppeal = $lockedInternship->attendanceAppeals()
                    ->whereDate(
                        'attendance_date',
                        $attendanceDate->toDateString()
                    )
                    ->whereIn('status', ['pending', 'approved'])
                    ->exists();

                if ($duplicateAppeal) {
                    throw ValidationException::withMessages([
                        'attendance_date' => 'Sudah ada pengajuan sanggah untuk tanggal tersebut yang masih menunggu pemeriksaan atau telah disetujui.',
                    ]);
                }

                // Hubungkan catatan absensi jika tersedia.
                // Jika mahasiswa tidak memiliki catatan pada tanggal itu,
                // hubungan dibiarkan NULL.
                $attendanceRecord = $lockedInternship->attendanceRecords()
                    ->whereDate(
                        'attendance_date',
                        $attendanceDate->toDateString()
                    )
                    ->first();

                $appeal = $lockedInternship->attendanceAppeals()->create([
                    'attendance_record_id' => $attendanceRecord?->id,
                    'attendance_date' => $attendanceDate->toDateString(),
                    'reason' => $data['reason'],
                ]);

                $appeal->reviewer_id = $primarySupervisor->id;
                $appeal->save();

                // Simpan semua foto di penyimpanan privat.
                foreach ($data['attachments'] as $file) {
                    $storagePath = $file->store(
                        'attendance-appeals/'.$lockedInternship->id,
                        'private'
                    );

                    if ($storagePath === false) {
                        throw new RuntimeException(
                            'Foto bukti gagal disimpan.'
                        );
                    }

                    $storedPaths[] = $storagePath;

                    $appeal->attachments()->create([
                        'storage_path' => $storagePath,
                        'original_filename' => PrivateFileService::sanitizeFilename(
                            $file->getClientOriginalName(),
                            'bukti-sanggah'
                        ),
                        'mime_type' => $file->getMimeType(),
                        'file_size_bytes' => $file->getSize(),
                        'uploaded_at' => CarbonImmutable::now($timezone),
                    ]);
                }

                return $appeal;
            }, attempts: 3);
        } catch (Throwable $exception) {
            // Hapus file apabila transaksi database gagal.
            if ($storedPaths !== []) {
                Storage::disk('private')->delete($storedPaths);
            }

            throw $exception;
        }

        return to_route(
            'dashboard.student.attendance-appeals.show',
            $appeal->id
        )->with(
            'status',
            'Pengajuan sanggah berhasil dikirim dan menunggu pemeriksaan Admin/Pembimbing Utama.'
        );
    }

    /**
     * Menampilkan detail pengajuan milik mahasiswa.
     */
    public function show(
        Request $request,
        int $attendanceAppealId
    ): View {
        $student = $request->user('web');

        $appeal = $this->appealsForStudent($student)
            ->with([
                'internship:id,unit_name,student_id',
                'reviewer:id,name',
                'attachments',
                'attendanceRecord:id,attendance_date,status',
            ])
            ->whereKey($attendanceAppealId)
            ->firstOrFail();

        return view('dashboard.student.attendance-appeals.show', [
            'student' => $student,
            'appeal' => $appeal,
        ]);
    }

    /**
     * Mengunduh foto bukti melalui penyimpanan privat.
     */
    public function downloadAttachment(
        Request $request,
        int $attendanceAppealId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $student = $request->user('web');

        $attachment = AttendanceAppealAttachment::query()
            ->whereKey($attachmentId)
            ->where('attendance_appeal_id', $attendanceAppealId)
            ->whereHas(
                'attendanceAppeal.internship',
                function ($query) use ($student): void {
                    $query->where('student_id', $student->id);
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
     * Query dasar yang membatasi pengajuan hanya milik mahasiswa login.
     */
    private function appealsForStudent(User $student): Builder
    {
        return AttendanceAppeal::query()
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            });
    }
}
