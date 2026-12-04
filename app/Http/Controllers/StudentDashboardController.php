<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Internship;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user('web');
        $today = CarbonImmutable::now((string) config('app.timezone'))->toDateString();
        $internships = $student->internshipsAsStudent()
            ->with([
                'primarySupervisor:id,name',
                'attendanceRecords' => fn (HasMany $query) => $query
                    ->with('internship:id,unit_name')
                    ->orderByDesc('attendance_date'),

                // Mahasiswa hanya menerima evaluasi yang sudah dikirim.
                'evaluation' => fn ($query) => $query
                    ->where('status', 'submitted')
                    ->with('items'),
                'activeCertificate',
            ])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $activeInternships = $internships
            ->filter(fn (Internship $internship): bool => $internship->currentStatus() === config('internships.statuses.active.code'))
            ->values();
        $activeInternship = $activeInternships->count() === 1 ? $activeInternships->first() : null;
        $todayRecord = $activeInternship?->attendanceRecords->first(
            fn (AttendanceRecord $record): bool => $record->attendance_date->toDateString() === $today
        );

        return view('dashboard.student.index', [
            'student' => $student,
            'internships' => $internships,
            'attendanceHistory' => $internships
                ->flatMap(fn (Internship $internship) => $internship->attendanceRecords)
                ->sortByDesc('attendance_date')
                ->values(),
            'activeInternshipCount' => $activeInternships->count(),
            'activeInternship' => $activeInternship,
            'todayRecord' => $todayRecord,
            'today' => $today,
        ]);
    }
}
