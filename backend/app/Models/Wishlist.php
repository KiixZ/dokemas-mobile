<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wishlist extends Model
{
    protected $fillable = [
        'user_id',
        'destination_id',
        'destination_ref_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Destinasi lokal lama. */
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