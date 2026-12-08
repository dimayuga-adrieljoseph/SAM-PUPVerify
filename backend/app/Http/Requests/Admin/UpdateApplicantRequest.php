<?php

namespace App\Http\Requests\Admin;

use App\Models\Applicant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Applicant $applicant */
        $applicant = $this->route('applicant');

        return [
            'examination_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('applicants', 'examination_number')->ignore($applicant->id)],
            'reference_number' => ['nullable', 'string', 'max:50', Rule::unique('applicants', 'reference_number')->ignore($applicant->id)],
            'surname' => ['sometimes', 'required', 'string', 'max:255'],
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['sometimes', 'required', 'date_format:Y-m-d', 'before:today'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'shs_school' => ['nullable', 'string', 'max:255'],
            'strand' => ['nullable', 'string', 'max:50'],
            'year_graduated' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'school_year' => ['nullable', 'string', 'max:20'],
            'batch_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
