<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'applicant_id',
    'examination_id',
    'program_id',
    'status',
    'pupcet_total_score',
    'remarks',
    'verified_by',
    'released_at',
])]
class ExaminationResult extends Model
{
    use HasFactory;

    public const STATUS_PASSED = 'PASSED';

    public const STATUS_FAILED = 'FAILED';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_ON_HOLD = 'ON_HOLD';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PASSED,
        self::STATUS_FAILED,
        self::STATUS_PENDING,
        self::STATUS_ON_HOLD,
    ];

    protected function casts(): array
    {
        return [
            'pupcet_total_score' => 'decimal:2',
            'released_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
