<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AttendanceAppealReviewController;
use App\Http\Controllers\Admin\AttendanceReviewController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\EvaluationComponentController;
use App\Http\Controllers\Admin\InternApplicationController;
use App\Http\Controllers\Admin\InternshipController;
use App\Http\Controllers\Admin\OffsiteAttendanceReviewController;
use App\Http\Controllers\Admin\SupervisorAccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\StudentAccountActivationController;
use App\Http\Controllers\Auth\SupervisorAccountActivationController;
use App\Http\Controllers\PublicApplicationController;
use App\Http\Controllers\StudentAttendanceAppealController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentAttendanceRequestController;
use App\Http\Controllers\StudentCertificateController;
use App\Http\Controllers\StudentDailyReportController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentOffsiteAttendanceController;
use App\Http\Controllers\Supervisor\SupervisorAttendanceRequestController;
use App\Http\Controllers\Supervisor\SupervisorDailyReportController;
use App\Http\Controllers\Supervisor\SupervisorDashboardController;
use App\Http\Controllers\Supervisor\SupervisorEvaluationController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$internalRoles = config('roles.internal', []);
$adminRole = array_search('Admin Kepegawaian', $internalRoles, true);

Route::get('/', function () {
    return view('welcome');
});

Route::get('/pendaftaran', [PublicApplicationController::class, 'create'])
    ->name('applications.create');

Route::post('/pendaftaran', [PublicApplicationController::class, 'store'])
    ->middleware('throttle:public-applications')
    ->name('applications.store');

Route::get('/aktivasi-akun/{token}', [StudentAccountActivationController::class, 'create'])
    ->middleware('throttle:student-activation')
    ->name('student-activation.create');
Route::post('/aktivasi-akun', [StudentAccountActivationController::class, 'store'])
    ->middleware('throttle:student-activation')
    ->name('student-activation.store');
Route::get('/aktivasi-pengawas/{token}', [SupervisorAccountActivationController::class, 'create'])
    ->middleware('throttle:student-activation')
    ->name('supervisor-activation.create');
Route::post('/aktivasi-pengawas', [SupervisorAccountActivationController::class, 'store'])
    ->middleware('throttle:student-activation')
    ->name('supervisor-activation.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () use ($internalRoles, $adminRole): void {
    Route::get('/dashboard', function (Request $request): RedirectResponse {
        return to_route('dashboard.'.$request->user('web')->role);
    })
        ->middleware('role:'.implode(',', array_keys($internalRoles)))
        ->name('dashboard');

    if (is_string($adminRole)) {
        Route::get('/dashboard/admin', [AdminDashboardController::class, 'index'])
            ->middleware('role:'.$adminRole)
            ->name('dashboard.admin');

        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/accounts')
            ->name('dashboard.admin.accounts.')
            ->controller(SupervisorAccountController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{user}/edit', 'edit')->whereNumber('user')->name('edit');
                Route::put('/{user}', 'update')->whereNumber('user')->name('update');
                Route::post('/{user}/toggle', 'toggle')->whereNumber('user')->name('toggle');
                Route::delete('/{user}', 'destroy')->whereNumber('user')->name('destroy');
                Route::post('/{user}/activation-link', 'resendActivation')
                    ->whereNumber('user')
                    ->middleware('throttle:student-activation')
                    ->name('activation.resend');
            });

        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/applications')
            ->name('dashboard.admin.applications.')
            ->controller(InternApplicationController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{internApplication}', 'show')->name('show');
                Route::get('/{internApplication}/documents/{document}', 'download')
                    ->scopeBindings()
                    ->name('documents.download');
                Route::post('/{internApplication}/decision', 'decide')->name('decide');
                Route::post('/{internApplication}/activation-link', 'resendActivation')
                    ->middleware('throttle:student-activation-resend')
                    ->name('activation.resend');
            });

        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/internships')
            ->name('dashboard.admin.internships.')
            ->controller(InternshipController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::get('/{internship}/edit', 'edit')->name('edit');
                Route::post('/', 'store')->name('store');
                Route::put('/{internship}', 'update')->name('update');
                Route::get('/{internship}', 'show')->name('show');
            });

        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/attendance')
            ->name('dashboard.admin.attendance.')
            ->controller(AttendanceReviewController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{attendanceRecord}', 'show')->whereNumber('attendanceRecord')->name('show');
                Route::post('/{attendanceRecord}/check-out', 'updateCheckout')->whereNumber('attendanceRecord')->name('checkout.update');
                Route::post('/{attendanceRecord}/check-out/cancel', 'cancelCheckout')->whereNumber('attendanceRecord')->name('checkout.cancel');
            });

        // Verifikasi absensi tugas luar oleh Admin/Pembimbing Utama.
        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/offsite-attendance')
            ->name('dashboard.admin.offsite-attendance.')
            ->controller(OffsiteAttendanceReviewController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');

                Route::get('/{offsiteAttendanceId}', 'show')
                    ->whereNumber('offsiteAttendanceId')
                    ->name('show');

                Route::get('/{offsiteAttendanceId}/attachments/{attachmentId}', 'downloadAttachment')
                    ->whereNumber('offsiteAttendanceId')
                    ->whereNumber('attachmentId')
                    ->name('attachments.download');

                Route::get('/{offsiteAttendanceId}/attachments/{attachmentId}/preview', 'previewAttachment')
                    ->whereNumber('offsiteAttendanceId')
                    ->whereNumber('attachmentId')
                    ->name('attachments.preview');

                Route::post('/{offsiteAttendanceId}/decision', 'decide')
                    ->whereNumber('offsiteAttendanceId')
                    ->name('decision');
            });

        // Verifikasi sanggah absensi oleh Admin/Pembimbing Utama.
        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/attendance-appeals')
            ->name('dashboard.admin.attendance-appeals.')
            ->controller(AttendanceAppealReviewController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');

                Route::get('/{attendanceAppealId}', 'show')
                    ->whereNumber('attendanceAppealId')
                    ->name('show');

                Route::get('/{attendanceAppealId}/attachments/{attachmentId}', 'downloadAttachment')
                    ->whereNumber('attendanceAppealId')
                    ->whereNumber('attachmentId')
                    ->name('attachments.download');

                Route::get('/{attendanceAppealId}/attachments/{attachmentId}/preview', 'previewAttachment')
                    ->whereNumber('attendanceAppealId')
                    ->whereNumber('attachmentId')
                    ->name('attachments.preview');

                Route::post('/{attendanceAppealId}/decision', 'decide')
                    ->whereNumber('attendanceAppealId')
                    ->name('decision');
            });

        // Pengaturan komponen dan bobot penilaian akhir.
        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/evaluation-components')
            ->name('dashboard.admin.evaluation-components.')
            ->controller(EvaluationComponentController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');

                Route::get('/create', 'create')->name('create');

                Route::post('/', 'store')->name('store');

                Route::get('/{evaluationComponent}/edit', 'edit')
                    ->whereNumber('evaluationComponent')
                    ->name('edit');

                Route::put('/{evaluationComponent}', 'update')
                    ->whereNumber('evaluationComponent')
                    ->name('update');

                Route::post('/{evaluationComponent}/toggle', 'toggle')
                    ->whereNumber('evaluationComponent')
                    ->name('toggle');

                Route::delete('/{evaluationComponent}', 'destroy')
                    ->whereNumber('evaluationComponent')
                    ->name('destroy');
            });

        // Pengelolaan dan penerbitan sertifikat magang oleh Admin.
        Route::middleware('role:'.$adminRole)
            ->prefix('/dashboard/admin/certificates')
            ->name('dashboard.admin.certificates.')
            ->controller(CertificateController::class)
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/settings', 'settings')->name('settings');
                Route::put('/settings', 'updateSettings')->name('settings.update');
                Route::post('/internships/{internship}/issue', 'issue')
                    ->whereNumber('internship')
                    ->name('issue');
                Route::post('/internships/{internship}/reissue', 'reissue')
                    ->whereNumber('internship')
                    ->name('reissue');
                Route::get('/{certificate}/download', 'download')
                    ->whereNumber('certificate')
                    ->name('download');
            });
    }

    foreach ($internalRoles as $role => $label) {
        if ($role === $adminRole) {
            continue;
        }

        if ($role === array_search('Mahasiswa', $internalRoles, true)) {
            Route::get('/dashboard/student', StudentDashboardController::class)
                ->middleware('role:'.$role)
                ->name('dashboard.student');
            Route::post('/dashboard/student/check-in', [StudentAttendanceController::class, 'checkIn'])
                ->middleware('role:'.$role)
                ->name('dashboard.student.check-in');
            Route::post('/dashboard/student/check-out', [StudentAttendanceController::class, 'checkOut'])
                ->middleware('role:'.$role)
                ->name('dashboard.student.check-out');
            // Halaman riwayat pengajuan absensi.
            Route::get('/dashboard/student/attendance-requests', [
                StudentAttendanceRequestController::class,
                'index',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.attendance-requests.index');

            // Halaman formulir pengajuan absensi.
            Route::get('/dashboard/student/attendance-requests/create', [
                StudentAttendanceRequestController::class,
                'create',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.attendance-requests.create');

            // Proses penyimpanan pengajuan absensi.
            Route::post('/dashboard/student/attendance-requests', [
                StudentAttendanceRequestController::class,
                'store',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.attendance-requests.store');

            // Daftar laporan harian mahasiswa.
            Route::get('/dashboard/student/daily-reports', [
                StudentDailyReportController::class,
                'index',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.daily-reports.index');

            // Formulir laporan harian.
            Route::get('/dashboard/student/daily-reports/create', [
                StudentDailyReportController::class,
                'create',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.daily-reports.create');

            // Menyimpan laporan baru atau versi revisi.
            Route::post('/dashboard/student/daily-reports', [
                StudentDailyReportController::class,
                'store',
            ])
                ->middleware('role:'.$role)
                ->name('dashboard.student.daily-reports.store');

            // Detail laporan dan riwayat versinya.
            Route::get('/dashboard/student/daily-reports/{dailyReportId}', [
                StudentDailyReportController::class,
                'show',
            ])
                ->whereNumber('dailyReportId')
                ->middleware('role:'.$role)
                ->name('dashboard.student.daily-reports.show');

            // Mengunduh lampiran laporan secara privat.
            Route::get('/dashboard/student/daily-reports/{dailyReportId}/attachments/{attachmentId}', [
                StudentDailyReportController::class,
                'downloadAttachment',
            ])
                ->whereNumber('dailyReportId')
                ->whereNumber('attachmentId')
                ->middleware('role:'.$role)
                ->name('dashboard.student.daily-reports.attachments.download');

            // Absensi tugas luar mahasiswa.
            Route::middleware('role:'.$role)
                ->prefix('/dashboard/student/offsite-attendance')
                ->name('dashboard.student.offsite-attendance.')
                ->controller(StudentOffsiteAttendanceController::class)
                ->group(function (): void {
                    Route::get('/', 'index')->name('index');

                    Route::get('/create', 'create')->name('create');

                    Route::post('/', 'store')->name('store');

                    Route::get('/{offsiteAttendanceId}', 'show')
                        ->whereNumber('offsiteAttendanceId')
                        ->name('show');

                    Route::post('/{offsiteAttendanceId}/check-out', 'checkOut')
                        ->whereNumber('offsiteAttendanceId')
                        ->name('check-out');

                    Route::post('/{offsiteAttendanceId}/submit', 'submit')
                        ->whereNumber('offsiteAttendanceId')
                        ->name('submit');

                    Route::post('/{offsiteAttendanceId}/attachments', 'uploadAttachments')
                        ->whereNumber('offsiteAttendanceId')
                        ->name('attachments.store');

                    Route::get('/{offsiteAttendanceId}/attachments/{attachmentId}', 'downloadAttachment')
                        ->whereNumber('offsiteAttendanceId')
                        ->whereNumber('attachmentId')
                        ->name('attachments.download');
                });
            // Sanggah/Banding absensi oleh mahasiswa.
            Route::middleware('role:'.$role)
                ->prefix('/dashboard/student/attendance-appeals')
                ->name('dashboard.student.attendance-appeals.')
                ->controller(StudentAttendanceAppealController::class)
                ->group(function (): void {
                    Route::get('/', 'index')->name('index');

                    Route::get('/create', 'create')->name('create');

                    Route::post('/', 'store')->name('store');

                    Route::get('/{attendanceAppealId}', 'show')
                        ->whereNumber('attendanceAppealId')
                        ->name('show');

                    Route::get('/{attendanceAppealId}/attachments/{attachmentId}', 'downloadAttachment')
                        ->whereNumber('attendanceAppealId')
                        ->whereNumber('attachmentId')
                        ->name('attachments.download');
                });

            // Sertifikat magang mahasiswa.
            Route::middleware('role:'.$role)
                ->prefix('/dashboard/student/certificates')
                ->name('dashboard.student.certificates.')
                ->controller(StudentCertificateController::class)
                ->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/{internshipId}/download', 'download')
                        ->whereNumber('internshipId')
                        ->name('download');
                });

            continue;
        }

        if ($role === 'supervisor') {
            Route::get('/dashboard/supervisor', [
                SupervisorDashboardController::class,
                'index',
            ])
                ->middleware('role:supervisor')
                ->name('dashboard.supervisor');

            // Detail mahasiswa bimbingan.
            Route::get('/dashboard/supervisor/internships/{internshipId}', [
                SupervisorDashboardController::class,
                'show',
            ])
                ->whereNumber('internshipId')
                ->middleware('role:supervisor')
                ->name('dashboard.supervisor.internships.show');

            // Route verifikasi pengajuan absensi Pengawas Bidang.
            Route::middleware('role:supervisor')
                ->prefix('/dashboard/supervisor/attendance-requests')
                ->name('dashboard.supervisor.attendance-requests.')
                ->controller(SupervisorAttendanceRequestController::class)
                ->group(function (): void {

                    // Daftar pengajuan mahasiswa bimbingan.
                    Route::get('/', 'index')
                        ->name('index');

                    // Detail pengajuan.
                    Route::get('/{attendanceRequestId}', 'show')
                        ->whereNumber('attendanceRequestId')
                        ->name('show');

                    // Unduh bukti pendukung secara privat.
                    Route::get('/{attendanceRequestId}/evidence', 'downloadEvidence')
                        ->whereNumber('attendanceRequestId')
                        ->name('evidence');

                    // Proses persetujuan atau penolakan.
                    Route::post('/{attendanceRequestId}/decision', 'decide')
                        ->whereNumber('attendanceRequestId')
                        ->name('decide');
                });

            // Route pemeriksaan laporan harian mahasiswa.
            Route::middleware('role:supervisor')
                ->prefix('/dashboard/supervisor/daily-reports')
                ->name('dashboard.supervisor.daily-reports.')
                ->controller(SupervisorDailyReportController::class)
                ->group(function (): void {

                    // Daftar laporan mahasiswa bimbingan.
                    Route::get('/', 'index')
                        ->name('index');

                    // Detail laporan beserta riwayat versinya.
                    Route::get('/{dailyReportId}', 'show')
                        ->whereNumber('dailyReportId')
                        ->name('show');

                    // Mengunduh lampiran laporan secara privat.
                    Route::get('/{dailyReportId}/attachments/{attachmentId}', 'downloadAttachment')
                        ->whereNumber('dailyReportId')
                        ->whereNumber('attachmentId')
                        ->name('attachments.download');

                    // Unduh lampiran laporan secara privat.
                    Route::get('/{dailyReportId}/attachments/{attachmentId}/preview', 'previewAttachment')
                        ->whereNumber('dailyReportId')
                        ->whereNumber('attachmentId')
                        ->name('attachments.preview');

                    // Proses persetujuan atau permintaan revisi.
                    Route::post('/{dailyReportId}/decision', 'decide')
                        ->whereNumber('dailyReportId')
                        ->name('decision');
                });

            // Penilaian akhir mahasiswa oleh Pengawas Bidang.
            Route::middleware('role:supervisor')
                ->prefix('/dashboard/supervisor/evaluations')
                ->name('dashboard.supervisor.evaluations.')
                ->controller(SupervisorEvaluationController::class)
                ->group(function (): void {
                    Route::get('/', 'index')
                        ->name('index');

                    Route::get('/{internshipId}', 'show')
                        ->whereNumber('internshipId')
                        ->name('show');

                    Route::post('/{internshipId}/start', 'start')
                        ->whereNumber('internshipId')
                        ->name('start');

                    Route::put('/{internshipId}', 'update')
                        ->whereNumber('internshipId')
                        ->name('update');
                });

            continue;
        }

        // Role lainnya tetap menggunakan halaman placeholder.
        Route::view('/dashboard/'.$role, 'dashboard.placeholder', [
            'roleLabel' => $label,
        ])
            ->middleware('role:'.$role)
            ->name('dashboard.'.$role);

    }

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
