<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorrectAttendanceCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('web');

        return $user !== null
            && $user->is_active === true
            && $user->role === array_search('Admin Kepegawaian', config('roles.internal', []), true);
    }

    public function rules(): array
    {
        return [
            'check_out_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'check_out_at.required' => 'Waktu Check-Out wajib diisi berdasarkan informasi yang dapat dipertanggungjawabkan.',
            'check_out_at.date_format' => 'Waktu Check-Out harus menggunakan tanggal dan waktu lokal yang valid.',
            'reason.required' => 'Alasan koreksi wajib diisi.',
            'reason.max' => 'Alasan koreksi tidak boleh lebih dari 2.000 karakter.',
        ];
    }
}
