<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDailyReportDecision extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                'string',
                Rule::in([
                    'approved',
                    'revision_requested',
                ]),
            ],

            'reviewer_note' => [
                'nullable',
                'required_if:decision,revision_requested',
                'string',
                'min:10',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' =>
                'Keputusan pemeriksaan wajib dipilih.',

            'decision.in' =>
                'Keputusan pemeriksaan tidak valid.',

            'reviewer_note.required_if' =>
                'Catatan wajib diisi apabila laporan perlu direvisi.',

            'reviewer_note.min' =>
                'Catatan revisi minimal 10 karakter.',

            'reviewer_note.max' =>
                'Catatan maksimal 5.000 karakter.',
        ];
    }
}