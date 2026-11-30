<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutputReportingSchedule extends Model
{
    protected $fillable = [
        'output_id',
        'reporting_period_id',
        'due_at',
        'max_revisions',
        'revision_deadline_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_revisions' => 'integer',
            'revision_deadline_at' => 'datetime',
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
}
