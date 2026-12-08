<?php

namespace App\Http\Resources;

use App\Models\Examination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Examination
 */
class ExaminationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'school_year' => $this->school_year,
            'batch_number' => $this->batch_number,
            'exam_date' => $this->exam_date?->toDateString(),
            'results_release_at' => $this->results_release_at?->toIso8601String(),
            'status' => $this->status,
            'description' => $this->description,
            'results_count' => $this->whenCounted('results'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
