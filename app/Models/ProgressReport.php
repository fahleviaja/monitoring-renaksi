<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgressReport extends Model
{
    protected $fillable = [
        'output_id',
        'reporting_period_id',
        'institution_id',
        'user_id',
        'progress_percentage',
        'execution_status',
        'revision_count',
        'physical_realization',
        'achievement_summary',
        'obstacles',
        'follow_up',
        'status',
        'reviewed_by',
        'review_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'physical_realization' => 'decimal:3',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function output(): BelongsTo
    {
        return $this->belongsTo(Output::class);
    }

    public function reportingPeriod(): BelongsTo
    {
        return $this->belongsTo(ReportingPeriod::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(SupportingEvidence::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ProgressReportSubmission::class)->orderBy('submission_number');
    }
}
