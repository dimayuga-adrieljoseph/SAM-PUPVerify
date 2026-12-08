<?php

namespace App\Http\Requests\Admin;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgramRequest extends FormRequest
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
        /** @var Program $program */
        $program = $this->route('program');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('programs', 'code')->ignore($program->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'college' => ['nullable', 'string', 'max:255'],
            'campus' => ['sometimes', 'required', 'string', 'max:255'],
            'pupcet_cutoff' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'slots' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
