<?php

namespace App\Http\Resources;

use App\Models\ResultImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ResultImport
 */
class ResultImportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'examination_id' => $this->examination_id,
            'imported_by' => $this->imported_by,
            'original_filename' => $this->original_filename,
            'stored_disk' => $this->stored_disk,
            'status' => $this->status,
            'total_rows' => $this->total_rows,
            'imported_count' => $this->imported_count,
            'updated_count' => $this->updated_count,
            'failed_count' => $this->failed_count,
            'errors' => $this->errors ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
