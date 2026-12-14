<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DestinationRef;
use App\Models\Review;
use Illuminate\Http\Request;

/**
 * Ulasan untuk destinasi.
 *
 * Mendukung dua sumber destinasi:
 *  - `destination_ref_id` → destinasi katalog live API Pemkab (utama).
 *  - `destination_id`     → destinasi lokal lama (kompatibilitas admin).
 *
 * Endpoint memakai `destination-refs/{ref}/reviews` untuk katalog Pemkab,
 * dan `destinations/{id}/reviews` untuk destinasi lokal.
 */
class ReviewController extends Controller
{
    /** GET /api/destination-refs/upstream/{upstreamId}/reviews — publik, untuk app. */
    public function indexByUpstream(int $upstreamId)
    {
        $ref = DestinationRef::where('upstream_id', $upstreamId)->first();
        if (! $ref) {
            return response()->json([]);
        }

        return $this->indexByRef($ref);
    }

    /** GET /api/destination-refs/{ref}/reviews — ulasan publik satu destinasi katalog. */
    public function indexByRef(DestinationRef $ref)
    {
        return $ref->reviews()
            ->with('user:id,name,avatar')
            ->where('status', 'public')
            ->latest()
            ->get();
    }

    /** GET /api/destinations/{destination}/reviews — kompatibilitas lama. */
    public function indexByDestination(\App\Models\Destination $destination)
    {
        return $destination->reviews()
            ->with('user:id,name,avatar')
            ->where('status', 'public')
            ->latest()
            ->get();
    }

    public function myReviews(Request $request)
    {
        return $request->user()->reviews()
            ->with([
                'destination:id,name,thumbnail',
                'destinationRef:id,upstream_id,name,image_url,category_name,sub_category_name',
            ])
            ->latest()
            ->get();
    }

    /** POST /api/destination-refs/{ref}/reviews */
    public function storeByRef(Request $request, DestinationRef $ref)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = Review::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'destination_ref_id' => $ref->id,
                'destination_id' => null,
            ],
            [
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                // Selalu menunggu moderasi admin.
                'status' => 'pending',
            ],
        );

        return response()->json($review->load('user:id,name,avatar'), 201);
    }

    /** POST /api/destinations/{destination}/reviews — kompatibilitas lama. */
    public function store(Request $request, \App\Models\Destination $destination)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = Review::updateOrCreate(
            ['user_id' => $request->user()->id, 'destination_id' => $destination->id],
            [
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'status' => 'pending',
            ],
        );

        $destination->recalcRating();

        return response()->json($review->load('user:id,name,avatar'), 201);
    }

    public function update(Request $request, Review $review)
    {
        $this->authorizeOwner($request, $review);

        $data = $request->validate([
            'rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['status'] = 'pending';

        $review->update($data);
        $review->destination?->recalcRating();

        return response()->json($review->load('user:id,name,avatar'));
    }

    public function destroy(Request $request, Review $review)
    {
        if (! $request->user()->isAdmin() && $review->user_id !== $request->user()->id) {
            abort(403, 'Forbidden.');
        }

        $destination = $review->destination;
        $review->delete();
        $destination?->recalcRating();

        return response()->json(['message' => 'Review deleted.']);
    }

    private function authorizeOwner(Request $request, Review $review): void
    {
        if ($review->user_id !== $request->user()->id) {
            abort(403, 'Forbidden.');
        }
    }
}