<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExaminationRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', Rule::unique('examinations', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'school_year' => ['required', 'string', 'max:20'],
            'batch_number' => ['nullable', 'string', 'max:50'],
            'exam_date' => ['required', 'date_format:Y-m-d'],
            'results_release_at' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'scheduled', 'published', 'archived'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
