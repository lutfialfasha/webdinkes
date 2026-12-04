<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInternshipRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $adminRole = array_search('Admin Kepegawaian', config('roles.internal', []), true);

        return $this->user('web')?->role === $adminRole;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $supervisorRole = 'supervisor';

        return [
            'intern_application_id' => ['required', 'integer', Rule::exists('intern_applications', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'unit_name' => ['required', 'string', 'max:255'],
            'primary_supervisor_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'field_supervisor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', $supervisorRole)
                    ->where('is_active', true),
            ],
            'field_supervisor_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'intern_application_id.required' => 'Mahasiswa wajib dipilih.',
            'intern_application_id.integer' => 'Pilihan mahasiswa tidak valid.',
            'intern_application_id.exists' => 'Pendaftaran mahasiswa tidak ditemukan.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date_format' => 'Format tanggal mulai tidak valid.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date_format' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal daripada tanggal mulai.',
            'unit_name.required' => 'Unit/bidang penempatan wajib diisi.',
            'unit_name.string' => 'Unit/bidang penempatan harus berupa teks.',
            'unit_name.max' => 'Unit/bidang penempatan maksimal 255 karakter.',
            'primary_supervisor_id.required' => 'Pembimbing utama wajib dipilih.',
            'primary_supervisor_id.integer' => 'Pilihan pembimbing utama tidak valid.',
            'primary_supervisor_id.exists' => 'Akun pembimbing utama tidak ditemukan.',
            'field_supervisor_id.required' => 'Pengawas Bidang wajib dipilih.',
            'field_supervisor_id.integer' => 'Pilihan Pengawas Bidang tidak valid.',
            'field_supervisor_id.exists' => 'Pengawas Bidang harus merupakan akun Pengawas yang aktif.',
            'field_supervisor_name.string' => 'Nama pengawas bidang harus berupa teks.',
            'field_supervisor_name.max' => 'Nama pengawas bidang maksimal 255 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'intern_application_id' => 'mahasiswa',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'unit_name' => 'unit/bidang penempatan',
            'primary_supervisor_id' => 'pembimbing utama',
            'field_supervisor_id' => 'Pengawas Bidang',
            'field_supervisor_name' => 'nama pengawas bidang',
        ];
    }
}
