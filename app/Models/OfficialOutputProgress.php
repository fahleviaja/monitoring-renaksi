<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialOutputProgress extends Model
{
    protected $fillable = [
        'output_id',
        'reporting_period_id',
        'source_report_id',
        'progress_percentage',
        'execution_status',
        'decision_note',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'integer',
            'decided_at' => 'datetime',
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

    public function sourceReport(): BelongsTo
    {
        return $this->belongsTo(ProgressReport::class, 'source_report_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
