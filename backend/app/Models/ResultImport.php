<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'examination_id',
    'imported_by',
    'original_filename',
    'stored_disk',
    'stored_path',
    'status',
    'total_rows',
    'imported_count',
    'updated_count',
    'failed_count',
    'errors',
])]
class ResultImport extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'imported_count' => 'integer',
            'updated_count' => 'integer',
            'failed_count' => 'integer',
            'errors' => 'array',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
