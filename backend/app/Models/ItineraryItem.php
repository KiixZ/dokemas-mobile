<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryItem extends Model
{
    protected $fillable = [
        'itinerary_id',
        'destination_id',
        'destination_ref_id',
        'visit_date',
        'visit_time',
        'order',
        'note',
    ];

    protected function casts(): array
    {
        return ['visit_date' => 'date'];
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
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