<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'school_year', 'batch_number', 'exam_date', 'results_release_at', 'status', 'description'])]
class Examination extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'results_release_at' => 'datetime',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExaminationResult::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('results_release_at')
                    ->orWhere('results_release_at', '<=', now());
            });
    }

    public function isReleased(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        return $this->results_release_at === null || $this->results_release_at->lte(now());
    }
}
