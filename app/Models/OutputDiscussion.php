<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $output_id
 * @property int $user_id
 * @property string|null $message
 * @property string|null $original_name
 * @property string|null $disk
 * @property string|null $path
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property-read User $user
 */
class OutputDiscussion extends Model
{
    protected $fillable = [
        'output_id',
        'user_id',
        'message',
        'original_name',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
    ];

    public function output(): BelongsTo
    {
        return $this->belongsTo(Output::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
