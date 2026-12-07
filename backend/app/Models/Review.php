<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'user_id', 'destination_id', 'destination_ref_id',
        'rating', 'comment', 'status', 'flag_count', 'flag_reason',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'flag_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Destinasi lokal lama (admin). */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /** Destinasi katalog live Pemkab (utama). */
    public function destinationRef(): BelongsTo
    {
        return $this->belongsTo(DestinationRef::class);
    }
}