<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'college', 'campus', 'pupcet_cutoff', 'slots', 'is_active'])]
class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'pupcet_cutoff' => 'decimal:2',
            'slots' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function examinationResults(): HasMany
    {
        return $this->hasMany(ExaminationResult::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
