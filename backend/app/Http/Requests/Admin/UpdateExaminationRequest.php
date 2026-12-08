<?php

namespace App\Http\Requests\Admin;

use App\Models\Examination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExaminationRequest extends FormRequest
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
        /** @var Examination $examination */
        $examination = $this->route('examination');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('examinations', 'code')->ignore($examination->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'school_year' => ['sometimes', 'required', 'string', 'max:20'],
            'batch_number' => ['nullable', 'string', 'max:50'],
            'exam_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'results_release_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'required', 'string', Rule::in(['draft', 'scheduled', 'published', 'archived'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
