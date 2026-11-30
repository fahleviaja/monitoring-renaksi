<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = ['program_id', 'program_target_id', 'official_code', 'name', 'source_page'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function programTarget(): BelongsTo
    {
        return $this->belongsTo(ProgramTarget::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(Output::class);
    }
}
