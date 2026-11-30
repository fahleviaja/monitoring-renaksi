<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportingPeriod extends Model
{
    protected $fillable = ['name', 'year', 'month', 'starts_at', 'ends_at', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['month' => 'integer', 'starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProgressReport::class);
    }

    public function officialProgress(): HasMany
    {
        return $this->hasMany(OfficialOutputProgress::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(OutputReportingSchedule::class);
    }
}
