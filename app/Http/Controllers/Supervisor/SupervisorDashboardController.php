<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupervisorDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $supervisor = $request->user();
        $today = now('Asia/Makassar')->toDateString();

        // Hanya mengambil periode yang ditugaskan kepada Pengawas login.
        $baseQuery = Internship::query()
            ->where('field_supervisor_id', $supervisor->id);

        $totalPeriods = (clone $baseQuery)->count();

        $totalStudents = (clone $baseQuery)
            ->distinct()
            ->count('student_id');

        $activePeriods = (clone $baseQuery)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $upcomingPeriods = (clone $baseQuery)
            ->whereDate('start_date', '>', $today)
            ->count();

        $completedPeriods = (clone $baseQuery)
            ->whereDate('end_date', '<', $today)
            ->count();

        // Ambil data mahasiswa dan jumlah absensi/laporan.
        $internships = (clone $baseQuery)
            ->with([
                'student:id,name,email',
                'application:id,institution_name',
            ])
            ->withCount([
                'attendanceRecords',
                'dailyReports',
            ])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('dashboard.supervisor.index', [
            'supervisor' => $supervisor,
            'internships' => $internships,
            'totalPeriods' => $totalPeriods,
            'totalStudents' => $totalStudents,
            'activePeriods' => $activePeriods,
            'upcomingPeriods' => $upcomingPeriods,
            'completedPeriods' => $completedPeriods,
            'today' => $today,
        ]);
    }

public function show(Request $request, int $internshipId): View
{
    // Hanya Pengawas yang ditugaskan boleh membuka detail periode ini.
    $internship = Internship::query()
        ->where('field_supervisor_id', $request->user()->id)
        ->with([
            'student:id,name,email',
            'application:id,institution_name',
            'primarySupervisor:id,name',
            'fieldSupervisor:id,name',
        ])
        ->findOrFail($internshipId);

    // Riwayat absensi periode magang.
    $attendanceRecords = $internship->attendanceRecords()
        ->orderByDesc('attendance_date')
        ->paginate(15, ['*'], 'attendance_page');

    // Riwayat laporan beserta seluruh versinya.
    $dailyReports = $internship->dailyReports()
        ->with([
            'versions' => function ($query) {
                $query->orderByDesc('version_number');
            },
        ])
        ->orderByDesc('report_date')
        ->paginate(10, ['*'], 'report_page');

    return view('dashboard.supervisor.show', [
        'supervisor' => $request->user(),
        'internship' => $internship,
        'attendanceRecords' => $attendanceRecords,
        'dailyReports' => $dailyReports,
    ]);
}

}
