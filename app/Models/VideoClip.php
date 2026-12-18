<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoClip extends Model
{
    protected $fillable = [
        'store_id',
        'uploaded_by_user_id',
        'title',
        'video_url',
        'thumbnail_url',
        'duration_seconds',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'store_id' => 'integer',
            'uploaded_by_user_id' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
