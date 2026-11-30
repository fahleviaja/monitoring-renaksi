<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = ['strategy_id', 'sub_strategy_id', 'name', 'source_page'];

    public function strategy(): BelongsTo
    {
        return $this->belongsTo(Strategy::class);
    }

    public function subStrategy(): BelongsTo
    {
        return $this->belongsTo(SubStrategy::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(ProgramTarget::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}
