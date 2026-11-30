<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportingEvidence extends Model
{
    protected $fillable = [
        'progress_report_id',
        'submission_id',
        'uploaded_by',
        'original_name',
        'description',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ProgressReport::class, 'progress_report_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProgressReportSubmission::class, 'submission_id');
    }
}
