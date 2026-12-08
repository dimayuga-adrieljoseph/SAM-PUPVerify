<?php

namespace App\Http\Requests\Admin;

use App\Models\ExaminationResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExaminationResultRequest extends FormRequest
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
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')->whereNull('deleted_at')],
            'status' => ['sometimes', 'required', 'string', Rule::in(ExaminationResult::STATUSES)],
            'pupcet_total_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'released_at' => ['nullable', 'date'],
        ];
    }
}
