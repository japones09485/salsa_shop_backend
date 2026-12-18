<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WallPost extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'body',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(WallPostReply::class)->orderBy('created_at');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(WallPostLike::class);
    }
}
