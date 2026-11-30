<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Strategy extends Model
{
    protected $fillable = ['official_number', 'name', 'source_page'];

    public function subStrategies(): HasMany
    {
        return $this->hasMany(SubStrategy::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
