<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubStrategy extends Model
{
    protected $fillable = ['strategy_id', 'name', 'source_page'];

    public function strategy(): BelongsTo
    {
        return $this->belongsTo(Strategy::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
