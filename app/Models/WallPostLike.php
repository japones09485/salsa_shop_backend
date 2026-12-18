<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WallPostLike extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'wall_post_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'wall_post_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(WallPost::class, 'wall_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
