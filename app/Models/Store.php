<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'avatar_url',
        'banner_url',
        'background_url',
        'theme_color',
        'featured_category',
        'wompi_public_key',
        'wompi_integrity_secret',
        'wompi_events_secret',
        'description',
        'social_links',
        'city',
        'department',
        'status',
        'shipping_cost_national',
        'shipping_cost_international',
        'shipping_international_negotiable',
        'can_upload_videos',
    ];

    protected $hidden = [
        'wompi_integrity_secret',
        'wompi_events_secret',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'rating_avg' => 'decimal:2',
            'shipping_cost_national' => 'decimal:2',
            'shipping_cost_international' => 'decimal:2',
            'shipping_international_negotiable' => 'boolean',
            'can_upload_videos' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): ?User
    {
        return $this->users->firstWhere('store_role', 'propietario');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function videoClips(): HasMany
    {
        return $this->hasMany(VideoClip::class);
    }

    public function follows(): HasMany
    {
        return $this->hasMany(StoreFollow::class);
    }
}
