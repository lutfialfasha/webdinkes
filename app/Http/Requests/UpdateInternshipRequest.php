<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInternshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        $adminRole = array_search('Admin Kepegawaian', config('roles.internal', []), true);

        return $this->user('web')?->role === $adminRole;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $supervisorRole = 'supervisor';

        return [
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
}
