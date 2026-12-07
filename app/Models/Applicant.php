<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'examination_number',
    'reference_number',
    'surname',
    'first_name',
    'middle_name',
    'suffix',
    'date_of_birth',
    'email',
    'shs_school',
    'strand',
    'year_graduated',
    'school_year',
    'batch_number',
])]
class Applicant extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'year_graduated' => 'integer',
        ];
    }

    public function examinationResults(): HasMany
    {
        return $this->hasMany(ExaminationResult::class);
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->first_name,
            $this->middle_name,
            $this->surname,
            $this->suffix,
        ]);

        return implode(' ', $parts);
    }
}
