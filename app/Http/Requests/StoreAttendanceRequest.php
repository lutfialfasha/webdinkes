<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendanceRequest extends FormRequest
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

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'accuracy' => [
                'required',
                'numeric',
                'gt:0',
                'lte:'.config('attendance.maximum_accuracy_meters'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitude.required' => 'Lokasi GPS belum tersedia. Silakan ambil lokasi perangkat kembali.',
            'latitude.numeric' => 'Latitude GPS tidak valid.',
            'latitude.between' => 'Latitude GPS harus berada di antara -90 dan 90.',

            'longitude.required' => 'Lokasi GPS belum tersedia. Silakan ambil lokasi perangkat kembali.',
            'longitude.numeric' => 'Longitude GPS tidak valid.',
            'longitude.between' => 'Longitude GPS harus berada di antara -180 dan 180.',

            'accuracy.required' => 'Akurasi GPS belum tersedia. Silakan ambil lokasi perangkat kembali.',
            'accuracy.numeric' => 'Nilai akurasi GPS tidak valid.',
            'accuracy.gt' => 'Akurasi GPS harus lebih besar dari 0 meter.',
            'accuracy.lte' => 'Akurasi GPS lebih dari '.config('attendance.maximum_accuracy_meters').' meter. Silakan coba mengambil lokasi kembali.',
        ];
    }
}
