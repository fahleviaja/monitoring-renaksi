<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $title
 * @property string $category
 * @property string|null $content
 * @property string|null $original_name
 * @property string|null $disk
 * @property string|null $path
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property \Illuminate\Support\Carbon|null $published_at
 * @property-read User|null $author
 */
class Announcement extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'content',
        'original_name',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
