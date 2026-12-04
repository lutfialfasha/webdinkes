<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentDailyReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return [
            'daily_report_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'report_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'activity_description' => [
                'required',
                'string',
                'min:20',
                'max:10000',
            ],

            'attachments' => [
                'nullable',
                'array',
            ],

            'attachments.*' => [
            'file',
            'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
            'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'report_date.required' =>
                'Tanggal laporan wajib diisi.',

            'report_date.before_or_equal' =>
                'Tanggal laporan tidak boleh melebihi hari ini.',

            'activity_description.required' =>
                'Rincian kegiatan wajib diisi.',

            'activity_description.min' =>
                'Rincian kegiatan minimal 20 karakter.',

            'activity_description.max' =>
                'Rincian kegiatan maksimal 10.000 karakter.',

            'attachments.*.mimes' =>
            'Lampiran hanya boleh berupa PDF, Word, Excel, JPG, JPEG, atau PNG.',

            'attachments.*.max' =>
                'Ukuran setiap lampiran maksimal 5 MB.',
        ];
    }
}