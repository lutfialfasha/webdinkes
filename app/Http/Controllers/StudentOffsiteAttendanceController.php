<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Models\OffsiteAttendance;
use App\Models\OffsiteAttendanceAttachment;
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

class StudentOffsiteAttendanceController extends Controller
{
    /**
     * Menampilkan daftar absensi tugas luar milik mahasiswa.
     */
    public function index(Request $request): View
    {
        $student = $request->user('web');

        $offsiteAttendances = OffsiteAttendance::query()
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            })
            ->with([
                'internship:id,unit_name,student_id',
                'attachments',
                'reviewer:id,name',
            ])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.student.offsite-attendance.index', [
            'student' => $student,
            'offsiteAttendances' => $offsiteAttendances,
        ]);
    }

    /**
     * Menampilkan formulir pembuatan aktivitas tugas luar.
     */
    public function create(Request $request): View
    {
        return view('dashboard.student.offsite-attendance.create', [
            'student' => $request->user('web'),
        ]);
    }

    /**
     * Membuat aktivitas sekaligus mencatat Check-In.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'activity_date' => ['required', 'date_format:Y-m-d'],
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_location' => ['required', 'string', 'max:255'],
            'activity_description' => ['nullable', 'string', 'max:5000'],
        ], [
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'activity_date.date_format' => 'Format tanggal kegiatan tidak valid.',
            'activity_name.required' => 'Nama kegiatan wajib diisi.',
            'activity_location.required' => 'Lokasi kegiatan wajib diisi.',
        ]);

        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $timezoneNow = CarbonImmutable::now($timezone);

        $activityDate = CarbonImmutable::parse(
            $data['activity_date'],
            $timezone
        );

        if ($activityDate->toDateString() !== $timezoneNow->toDateString()) {
            throw ValidationException::withMessages([
                'activity_date' => 'Tanggal kegiatan tugas luar harus sesuai dengan hari ini karena Check-In dicatat langsung.',
            ]);
        }

        // Cari periode magang yang mencakup tanggal kegiatan.
        $matchingInternships = $student->internshipsAsStudent()
            ->whereDate('start_date', '<=', $activityDate->toDateString())
            ->whereDate('end_date', '>=', $activityDate->toDateString())
            ->with('primarySupervisor:id,name,role,is_active')
            ->get();

        if ($matchingInternships->isEmpty()) {
            throw ValidationException::withMessages([
                'activity_date' => 'Tanggal kegiatan harus berada dalam periode magang Anda.',
            ]);
        }

        if ($matchingInternships->count() > 1) {
            throw ValidationException::withMessages([
                'activity_date' => 'Tanggal kegiatan cocok dengan lebih dari satu periode magang. Silakan hubungi Admin.',
            ]);
        }

        $internship = $matchingInternships->sole();

        // Pastikan Pembimbing Utama tersedia dan aktif.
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
                'activity_date' => 'Periode magang belum memiliki Admin/Pembimbing Utama yang aktif. Silakan hubungi Admin.',
            ]);
        }

        // Aktivitas dibuat bersamaan dengan pencatatan Check-In.
        $offsiteAttendance = DB::transaction(function () use (
            $student,
            $internship,
            $data,
            $activityDate,
            $timezoneNow
        ): OffsiteAttendance {
            $lockedInternship = Internship::query()
                ->whereKey($internship->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $lockedInternship->offsiteAttendances()->create([
                'activity_date' => $activityDate->toDateString(),
                'activity_name' => $data['activity_name'],
                'activity_location' => $data['activity_location'],
                'activity_description' => $data['activity_description'] ?? null,
                'check_in_at' => $timezoneNow,
                'status' => 'in_progress',
            ]);
        }, attempts: 3);

        return to_route(
            'dashboard.student.offsite-attendance.show',
            $offsiteAttendance->id
        )->with(
            'status',
            'Aktivitas tugas luar berhasil dibuat dan Check-In berhasil dicatat.'
        );
    }

    /**
     * Menampilkan detail aktivitas tugas luar milik mahasiswa.
     */
    public function show(
        Request $request,
        int $offsiteAttendanceId
    ): View {
        $student = $request->user('web');

        $offsiteAttendance = $this->attendancesForStudent($student)
            ->with([
                'internship:id,unit_name,student_id',
                'attachments',
                'reviewer:id,name',
            ])
            ->whereKey($offsiteAttendanceId)
            ->firstOrFail();

        return view('dashboard.student.offsite-attendance.show', [
            'student' => $student,
            'offsiteAttendance' => $offsiteAttendance,
        ]);
    }

    /**
     * Mencatat Check-Out tugas luar menggunakan waktu server.
     */
    public function checkOut(
        Request $request,
        int $offsiteAttendanceId
    ): RedirectResponse {
        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        DB::transaction(function () use (
            $student,
            $offsiteAttendanceId,
            $timezone
        ): void {
            $offsiteAttendance = $this->attendancesForStudent($student)
                ->whereKey($offsiteAttendanceId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($offsiteAttendance->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-Out tidak dapat dilakukan karena status aktivitas bukan sedang berlangsung.',
                ]);
            }

            if ($offsiteAttendance->check_out_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-Out untuk aktivitas ini sudah tercatat.',
                ]);
            }

            $checkOutAt = CarbonImmutable::now($timezone);

            if (
                $checkOutAt->lt(
                    CarbonImmutable::parse(
                        $offsiteAttendance->check_in_at,
                        $timezone
                    )
                )
            ) {
                throw ValidationException::withMessages([
                    'attendance' => 'Waktu Check-Out tidak boleh lebih awal dari Check-In.',
                ]);
            }

            $offsiteAttendance->update([
                'check_out_at' => $checkOutAt,
            ]);
        }, attempts: 3);

        return to_route(
            'dashboard.student.offsite-attendance.show',
            $offsiteAttendanceId
        )->with(
            'status',
            'Check-Out berhasil dicatat. Silakan unggah foto dokumentasi kegiatan sebelum mengirim pengajuan.'
        );
    }

    /**
     * Mengunggah foto bukti dan mengirim aktivitas untuk diverifikasi.
     */
    /**
     * Mengunggah foto dokumentasi kapan saja setelah Check-In.
     */
    public function uploadAttachments(
        Request $request,
        int $offsiteAttendanceId
    ): RedirectResponse {
        $data = $request->validate([
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'attachments.required' => 'Minimal satu foto dokumentasi wajib dipilih.',
            'attachments.min' => 'Minimal satu foto dokumentasi wajib dipilih.',
            'attachments.*.image' => 'Berkas dokumentasi harus berupa gambar.',
            'attachments.*.mimes' => 'Format foto yang diperbolehkan adalah JPG, JPEG, PNG, atau WEBP.',
            'attachments.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $storedPaths = [];

        try {
            DB::transaction(function () use (
                $student,
                $offsiteAttendanceId,
                $data,
                $timezone,
                &$storedPaths
            ): void {
                $offsiteAttendance = $this->attendancesForStudent($student)
                    ->whereKey($offsiteAttendanceId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($offsiteAttendance->status !== 'in_progress') {
                    throw ValidationException::withMessages([
                        'attendance' => 'Foto tidak dapat ditambahkan karena aktivitas sudah dikirim atau selesai diverifikasi.',
                    ]);
                }

                if ($offsiteAttendance->check_in_at === null) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Check-In harus tercatat sebelum mengunggah foto.',
                    ]);
                }

                foreach ($data['attachments'] as $file) {
                    $storagePath = $file->store(
                        'offsite-attendance/'.$offsiteAttendance->internship_id,
                        'private'
                    );

                    if ($storagePath === false) {
                        throw new RuntimeException(
                            'Foto dokumentasi gagal disimpan.'
                        );
                    }

                    $storedPaths[] = $storagePath;

                    $offsiteAttendance->attachments()->create([
                        'storage_path' => $storagePath,
                        'original_filename' => PrivateFileService::sanitizeFilename(
                            $file->getClientOriginalName(),
                            'dokumentasi-tugas-luar'
                        ),
                        'mime_type' => $file->getMimeType(),
                        'file_size_bytes' => $file->getSize(),
                        'uploaded_at' => CarbonImmutable::now($timezone),
                    ]);
                }
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('private')->delete($storedPaths);
            }

            throw $exception;
        }

        return to_route(
            'dashboard.student.offsite-attendance.show',
            $offsiteAttendanceId
        )->with(
            'status',
            'Foto dokumentasi berhasil diunggah. Anda masih dapat menambahkan foto lainnya sebelum mengirim pengajuan.'
        );
    }

    /**
     * Mengirim aktivitas untuk diverifikasi setelah Check-Out dan foto tersedia.
     */
    public function submit(
        Request $request,
        int $offsiteAttendanceId
    ): RedirectResponse {
        $student = $request->user('web');
        $timezone = (string) config('app.timezone', 'Asia/Makassar');

        DB::transaction(function () use (
            $student,
            $offsiteAttendanceId,
            $timezone
        ): void {
            $offsiteAttendance = $this->attendancesForStudent($student)
                ->whereKey($offsiteAttendanceId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($offsiteAttendance->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'attendance' => 'Aktivitas ini sudah dikirim atau telah selesai diverifikasi.',
                ]);
            }

            if ($offsiteAttendance->check_in_at === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-In belum tercatat.',
                ]);
            }

            if ($offsiteAttendance->check_out_at === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Lakukan Check-Out terlebih dahulu sebelum mengirim pengajuan.',
                ]);
            }

            if (! $offsiteAttendance->attachments()->exists()) {
                throw ValidationException::withMessages([
                    'attachments' => 'Minimal satu foto dokumentasi harus diunggah sebelum pengajuan dikirim.',
                ]);
            }

            $offsiteAttendance->loadMissing('internship');

            $primarySupervisorId = $offsiteAttendance
                ->internship
                ->primary_supervisor_id;

            if ($primarySupervisorId === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Periode magang belum memiliki Pembimbing Utama. Silakan hubungi Admin.',
                ]);
            }

            $offsiteAttendance->update([
                'status' => 'pending_review',
                'submitted_at' => CarbonImmutable::now($timezone),
                'reviewer_id' => $primarySupervisorId,
            ]);
        }, attempts: 3);

        return to_route(
            'dashboard.student.offsite-attendance.show',
            $offsiteAttendanceId
        )->with(
            'status',
            'Bukti kegiatan berhasil dikirim dan menunggu verifikasi Admin/Pembimbing Utama.'
        );
    }

    /**
     * Mengunduh foto dokumentasi milik mahasiswa melalui penyimpanan privat.
     */
    public function downloadAttachment(
        Request $request,
        int $offsiteAttendanceId,
        int $attachmentId,
        PrivateFileService $privateFiles
    ): StreamedResponse {
        $student = $request->user('web');

        $attachment = OffsiteAttendanceAttachment::query()
            ->whereKey($attachmentId)
            ->where('offsite_attendance_id', $offsiteAttendanceId)
            ->whereHas(
                'offsiteAttendance.internship',
                function ($query) use ($student): void {
                    $query->where('student_id', $student->id);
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
     * Query dasar yang membatasi data hanya milik mahasiswa login.
     */
    private function attendancesForStudent($student)
    {
        return OffsiteAttendance::query()
            ->whereHas('internship', function ($query) use ($student): void {
                $query->where('student_id', $student->id);
            });
    }
}
