<?php

namespace App\Http\Resources;

use App\Models\ExaminationResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExaminationResult
 */
class ExaminationResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'applicant_id' => $this->applicant_id,
            'examination_id' => $this->examination_id,
            'program_id' => $this->program_id,
            'status' => $this->status,
            'pupcet_total_score' => $this->pupcet_total_score !== null ? (float) $this->pupcet_total_score : null,
            'remarks' => $this->remarks,
            'verified_by' => $this->verified_by,
            'released_at' => $this->released_at?->toIso8601String(),
            'applicant_name' => $this->relationLoaded('applicant') && $this->applicant !== null
                ? trim($this->applicant->first_name.' '.$this->applicant->surname)
                : null,
            'examination_number' => $this->relationLoaded('applicant') && $this->applicant !== null
                ? $this->applicant->examination_number
                : null,
            'examination_name' => $this->relationLoaded('examination') && $this->examination !== null
                ? $this->examination->name
                : null,
            'program_name' => $this->relationLoaded('program') && $this->program !== null
                ? $this->program->name
                : null,
            'program_code' => $this->relationLoaded('program') && $this->program !== null
                ? $this->program->code
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
