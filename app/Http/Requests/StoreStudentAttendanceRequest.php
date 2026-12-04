<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $studentRole = array_search(
            'Mahasiswa',
            config('roles.internal', []),
            true
        );

        return $this->user('web')?->is_active === true
            && $this->user('web')?->role === $studentRole;
    }

    public function rules(): array
    {
        return [
            'request_type' => [
                'required',
                Rule::in(['correction', 'permission', 'sick']),
            ],

            'request_date' => [
                'nullable',
                'required_if:request_type,correction',
                'date',
            ],

            'start_date' => [
                'nullable',
                'required_if:request_type,permission,sick',
                'date',
            ],

            'end_date' => [
                'nullable',
                'required_if:request_type,permission,sick',
                'date',
                'after_or_equal:start_date',
            ],

            'requested_check_in_at' => [
                'nullable',
                'date_format:H:i',
            ],

            'requested_check_out_at' => [
                'nullable',
                'date_format:H:i',
            ],

            'reason' => [
                'required',
                'string',
                'min:10',
                'max:5000',
            ],

            'evidence' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $this->input('request_type') === 'correction'
                    && blank($this->input('requested_check_in_at'))
                    && blank($this->input('requested_check_out_at'))
                ) {
                    $validator->errors()->add(
                        'requested_check_in_at',
                        'Isi setidaknya salah satu waktu Check-In atau Check-Out yang ingin disanggah.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'request_type.required' => 'Jenis pengajuan harus dipilih.',
            'request_type.in' => 'Jenis pengajuan tidak valid.',

            'request_date.required_if' => 'Tanggal absensi yang disanggah harus diisi.',
            'request_date.date' => 'Tanggal absensi tidak valid.',

            'start_date.required_if' => 'Tanggal mulai harus diisi.',
            'start_date.date' => 'Tanggal mulai tidak valid.',

            'end_date.required_if' => 'Tanggal selesai harus diisi.',
            'end_date.date' => 'Tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',

            'requested_check_in_at.date_format' => 'Format waktu Check-In tidak valid.',
            'requested_check_out_at.date_format' => 'Format waktu Check-Out tidak valid.',

            'reason.required' => 'Alasan pengajuan harus diisi.',
            'reason.min' => 'Alasan pengajuan minimal 10 karakter.',
            'reason.max' => 'Alasan pengajuan maksimal 5.000 karakter.',

            'evidence.mimes' => 'Bukti harus berupa PDF, JPG, JPEG, atau PNG.',
            'evidence.max' => 'Ukuran bukti maksimal 5 MB.',
        ];
    }
}
