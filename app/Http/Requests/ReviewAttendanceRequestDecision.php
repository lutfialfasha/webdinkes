<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAttendanceRequestDecision extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->is_active === true
            && $this->user('web')?->role === 'supervisor';
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::in(['approved', 'rejected']),
            ],

            'reviewer_note' => [
                'nullable',
                'required_if:decision,rejected',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' =>
                'Keputusan pengajuan harus dipilih.',

            'decision.in' =>
                'Keputusan pengajuan tidak valid.',

            'reviewer_note.required_if' =>
                'Alasan penolakan wajib diisi.',

            'reviewer_note.max' =>
                'Catatan Pengawas maksimal 2.000 karakter.',
        ];
    }
}
