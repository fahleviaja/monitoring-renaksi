<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Output extends Model
{
    protected $fillable = [
        'activity_id',
        'extraction_key',
        'name',
        'target_completion',
        'institution_source_text',
        'extraction_activity_code',
        'extraction_note',
        'source_page',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'output_institutions')
            ->withPivot(['id', 'role', 'source_text'])
            ->withTimestamps();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProgressReport::class);
    }

    public function officialProgress(): HasMany
    {
        return $this->hasMany(OfficialOutputProgress::class);
    }

    public function reportingSchedules(): HasMany
    {
        return $this->hasMany(OutputReportingSchedule::class);
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(OutputDiscussion::class);
    }

    public function responsibleInstitutions(): BelongsToMany
    {
        return $this->institutions()->wherePivot('role', 'responsible');
    }

    public function relatedInstitutions(): BelongsToMany
    {
        return $this->institutions()->wherePivot('role', 'related');
    }
}
