<?php

namespace App\Http\Requests\Admin;

use App\Models\ExaminationResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExaminationResultRequest extends FormRequest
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
        return [
            'applicant_id' => [
                'required',
                'integer',
                Rule::exists('applicants', 'id')->whereNull('deleted_at'),
                Rule::unique('examination_results', 'applicant_id')
                    ->where(fn ($query) => $query->where('examination_id', $this->input('examination_id'))),
            ],
            'examination_id' => ['required', 'integer', Rule::exists('examinations', 'id')->whereNull('deleted_at')],
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')->whereNull('deleted_at')],
            'status' => ['required', 'string', Rule::in(ExaminationResult::STATUSES)],
            'pupcet_total_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'released_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'applicant_id.unique' => 'A result already exists for this applicant in the selected examination.',
        ];
    }
}
