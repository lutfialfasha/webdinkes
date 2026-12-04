<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Models\AttendanceRecord;
use App\Models\Internship;
use App\Models\User;
use App\Services\OfficeGeofence;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAttendanceController extends Controller
{
    public function checkIn(StoreAttendanceRequest $request, OfficeGeofence $geofence): RedirectResponse
    {
        $coordinates = $request->validated();
        $distance = $geofence->distanceInMeters(
            (float) $coordinates['latitude'],
            (float) $coordinates['longitude'],
        );
        $this->ensureWithinOfficeRadius($distance);
        $timezone = (string) config('app.timezone');
        $studentId = (int) $request->user('web')->getKey();

        DB::transaction(function () use ($coordinates, $distance, $studentId, $timezone): void {
            $student = User::query()->whereKey($studentId)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now($timezone);
            $internship = $this->activeInternship($student, $now);

            $existingRecord = AttendanceRecord::query()
                ->whereDate('attendance_date', $now->toDateString())
                ->whereHas('internship', fn (Builder $query) => $query->where('student_id', $student->id))
                ->lockForUpdate()
                ->exists();

            if ($existingRecord) {
                throw ValidationException::withMessages([
                    'attendance' => 'Absensi hari ini sudah memiliki Check-In. Check-In hanya dapat dilakukan satu kali per hari.',
                ]);
            }

            $record = new AttendanceRecord;
            $record->internship_id = $internship->id;
            $record->attendance_date = $now->toDateString();
            $record->check_in_at = $now->toDateTimeString();
            $record->check_in_latitude = $coordinates['latitude'];
            $record->check_in_longitude = $coordinates['longitude'];
            $record->check_in_accuracy_meters = $coordinates['accuracy'];
            $record->check_in_distance_meters = $distance;
            $record->check_in_location_validated = true;
            $record->check_in_validation_reason = 'within_geofence';
            $record->check_in_office_latitude = config('attendance.office.latitude');
            $record->check_in_office_longitude = config('attendance.office.longitude');
            $record->check_in_geofence_radius_meters = config('attendance.office.radius_meters');
            $record->status = 'checked_in';
            $record->save();
        }, attempts: 3);

        return to_route('dashboard.student')->with('status', 'Check-In berhasil dicatat pada waktu server.');
    }

    public function checkOut(StoreAttendanceRequest $request, OfficeGeofence $geofence): RedirectResponse
    {
        $coordinates = $request->validated();
        $distance = $geofence->distanceInMeters(
            (float) $coordinates['latitude'],
            (float) $coordinates['longitude'],
        );
        $this->ensureWithinOfficeRadius($distance);
        $timezone = (string) config('app.timezone');
        $studentId = (int) $request->user('web')->getKey();

        DB::transaction(function () use ($coordinates, $distance, $studentId, $timezone): void {
            $student = User::query()->whereKey($studentId)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now($timezone);
            $internship = $this->activeInternship($student, $now);
            $record = $internship->attendanceRecords()
                ->whereDate('attendance_date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->check_in_at === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-Out belum dapat dilakukan karena Check-In hari ini belum tercatat.',
                ]);
            }

            if ($record->check_out_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Check-Out hari ini sudah tercatat dan tidak dapat diulangi.',
                ]);
            }

            $record->check_out_at = $now->toDateTimeString();
            $record->check_out_latitude = $coordinates['latitude'];
            $record->check_out_longitude = $coordinates['longitude'];
            $record->check_out_accuracy_meters = $coordinates['accuracy'];
            $record->check_out_distance_meters = $distance;
            $record->check_out_location_validated = true;
            $record->check_out_validation_reason = 'within_geofence';
            $record->check_out_office_latitude = config('attendance.office.latitude');
            $record->check_out_office_longitude = config('attendance.office.longitude');
            $record->check_out_geofence_radius_meters = config('attendance.office.radius_meters');
            $record->status = 'completed';
            $record->save();
        }, attempts: 3);

        return to_route('dashboard.student')->with('status', 'Check-Out berhasil dicatat pada waktu server.');
    }

    private function activeInternship(User $student, CarbonImmutable $now): Internship
    {
        $internships = $student->internshipsAsStudent()
            ->whereDate('start_date', '<=', $now->toDateString())
            ->whereDate('end_date', '>=', $now->toDateString())
            ->lockForUpdate()
            ->get();

        if ($internships->count() > 1) {
            throw ValidationException::withMessages([
                'attendance' => 'Terdapat lebih dari satu periode magang aktif. Silakan hubungi Admin untuk memeriksa data periode Anda.',
            ]);
        }

        if ($internships->isEmpty()) {
            throw ValidationException::withMessages([
                'attendance' => 'Tidak ada periode magang aktif untuk tanggal hari ini. Absensi tidak dapat dilakukan.',
            ]);
        }

        return $internships->sole();
    }

    private function ensureWithinOfficeRadius(float $distance): void
    {
        if ($distance > (float) config('attendance.office.radius_meters')) {
            throw ValidationException::withMessages([
                'latitude' => 'Lokasi Anda lebih dari '.config('attendance.office.radius_meters').' meter dari kantor. Absensi tidak dicatat.',
            ]);
        }
    }
}
