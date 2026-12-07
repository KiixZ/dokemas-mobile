<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinationRef extends Model
{
    protected $table = 'destination_refs';

    protected $fillable = [
        'upstream_id',
        'name',
        'image_url',
        'category_name',
        'sub_category_name',
        'latitude',
        'longitude',
        'synced_at',
    ];

    protected $casts = [
        'upstream_id' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'synced_at' => 'datetime',
    ];

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}