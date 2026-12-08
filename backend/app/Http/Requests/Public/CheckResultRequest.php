<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class CheckResultRequest extends FormRequest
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
            'examination_number' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
