<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgramRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', Rule::unique('programs', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'college' => ['nullable', 'string', 'max:255'],
            'campus' => ['sometimes', 'required', 'string', 'max:255'],
            'pupcet_cutoff' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'slots' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
