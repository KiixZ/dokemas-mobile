<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    protected $fillable = [
        'user_id',
        'upstream_category_id',
        'category_name',
        'category_slug',
        'upstream_sub_category_id',
        'sub_category_name',
    ];

    protected function casts(): array
    {
        return [
            'upstream_category_id' => 'integer',
            'upstream_sub_category_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}