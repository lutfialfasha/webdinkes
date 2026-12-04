<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectAttendanceCheckoutRequest;
use App\Models\AttendanceCorrectionAudit;
use App\Models\AttendanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AttendanceReviewController extends Controller
{
    /**
     * Show attendance records belonging to internships supervised by the current admin.
     */
    public function index(Request $request): View
    {
        $records = AttendanceRecord::query()
            ->with(['internship.student', 'internship.application'])
            ->whereHas('internship', fn (Builder $query) => $query->where('primary_supervisor_id', $request->user('web')->id))
            ->latest('attendance_date')
            ->latest('id')
            ->paginate(25);

        return view('dashboard.admin.attendance.index', compact('records'));
    }

    /**
     * Show a record and its GPS evidence and correction history.
     */
    public function show(Request $request, int $attendanceRecord): View
    {
        $record = $this->recordsForAdmin($request)
            ->with(['internship.student', 'internship.application', 'correctionAudits.actorAdmin'])
            ->whereKey($attendanceRecord)
            ->firstOrFail();

        return view('dashboard.admin.attendance.show', ['record' => $record]);
    }

    /**
     * Correct an existing check-out or record a documented forgotten check-out.
     */
    public function updateCheckout(CorrectAttendanceCheckoutRequest $request, int $attendanceRecord): RedirectResponse
    {
        $values = $request->validated();
        $adminId = (int) $request->user('web')->getKey();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $checkOutAt = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $values['check_out_at'], $timezone);
        $reason = trim($values['reason']);

        DB::transaction(function () use ($attendanceRecord, $adminId, $checkOutAt, $reason): void {
            $record = AttendanceRecord::query()
                ->whereKey($attendanceRecord)
                ->whereHas('internship', fn (Builder $query) => $query->where('primary_supervisor_id', $adminId))
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->check_in_at === null) {
                throw ValidationException::withMessages([
                    'check_out_at' => 'Check-Out tidak dapat diisi karena Check-In belum tercatat.',
                ]);
            }

            if ($checkOutAt->lt(CarbonImmutable::parse($record->check_in_at, (string) config('app.timezone')))) {
                throw ValidationException::withMessages([
                    'check_out_at' => 'Waktu Check-Out tidak boleh lebih awal dari Check-In.',
                ]);
            }

            $beforeValues = $this->checkoutValues($record);
            $actionType = $record->check_out_at === null ? 'checkout_recorded' : 'checkout_corrected';

            $record->check_out_at = $checkOutAt->format('Y-m-d H:i:s');
            $record->status = 'completed';
            $record->save();

            $this->createAudit($record, $adminId, $actionType, $beforeValues, $this->checkoutValues($record), $reason);
        }, attempts: 3);

        return to_route('dashboard.admin.attendance.show', $attendanceRecord)
            ->with('status', 'Check-Out berhasil dikoreksi dan dicatat dalam audit.');
    }

    /**
     * Cancel a mistaken check-out and reopen the attendance session.
     */
    public function cancelCheckout(Request $request, int $attendanceRecord): RedirectResponse
    {
        $values = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.max' => 'Alasan pembatalan tidak boleh lebih dari 2.000 karakter.',
        ]);
        $adminId = (int) $request->user('web')->getKey();

        DB::transaction(function () use ($attendanceRecord, $adminId, $values): void {
            $record = AttendanceRecord::query()
                ->whereKey($attendanceRecord)
                ->whereHas('internship', fn (Builder $query) => $query->where('primary_supervisor_id', $adminId))
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->check_in_at === null || $record->check_out_at === null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Sesi tidak memiliki Check-Out yang dapat dibatalkan.',
                ]);
            }

            $beforeValues = $this->checkoutValues($record);

            foreach ($this->checkoutAttributeNames() as $attribute) {
                $record->{$attribute} = null;
            }
            $record->status = 'checked_in';
            $record->save();

            $this->createAudit(
                $record,
                $adminId,
                'checkout_cancelled',
                $beforeValues,
                $this->checkoutValues($record),
                trim($values['reason']),
            );
        }, attempts: 3);

        return to_route('dashboard.admin.attendance.show', $attendanceRecord)
            ->with('status', 'Check-Out dibatalkan. Sesi absensi dibuka kembali dan perubahan dicatat dalam audit.');
    }

    /**
     * Build the record query with mandatory supervisor ownership.
     */
    private function recordsForAdmin(Request $request): Builder
    {
        return AttendanceRecord::query()
            ->whereHas('internship', fn (Builder $query) => $query->where('primary_supervisor_id', $request->user('web')->id));
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutValues(AttendanceRecord $record): array
    {
        $attributes = [...$this->checkoutAttributeNames(), 'status'];
        $values = [];

        foreach ($attributes as $attribute) {
            $values[$attribute] = $record->getAttributes()[$attribute] ?? null;
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    private function checkoutAttributeNames(): array
    {
        return [
            'check_out_at',
            'check_out_latitude',
            'check_out_longitude',
            'check_out_accuracy_meters',
            'check_out_distance_meters',
            'check_out_location_validated',
            'check_out_validation_reason',
            'check_out_office_latitude',
            'check_out_office_longitude',
            'check_out_geofence_radius_meters',
        ];
    }

    /**
     * Store one immutable audit row inside the attendance transaction.
     *
     * @param  array<string, mixed>  $beforeValues
     * @param  array<string, mixed>  $afterValues
     */
    private function createAudit(
        AttendanceRecord $record,
        int $adminId,
        string $actionType,
        array $beforeValues,
        array $afterValues,
        string $reason,
    ): void {
        $audit = new AttendanceCorrectionAudit;
        $audit->attendance_record_id = $record->id;
        $audit->actor_admin_id = $adminId;
        $audit->action_type = $actionType;
        $audit->before_values = $beforeValues;
        $audit->after_values = $afterValues;
        $audit->reason = $reason;
        $audit->created_at = now();
        if (! $audit->save()) {
            throw new RuntimeException('Audit koreksi absensi gagal disimpan.');
        }
    }
}
