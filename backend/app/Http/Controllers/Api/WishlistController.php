<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\DestinationRef;
use App\Models\Wishlist;
use Illuminate\Http\Request;

/**
 * Wishlist/favorit.
 *
 * Mendukung destinasi katalog live Pemkab lewat `destination_ref_id`.
 * `destination_id` (lokal) tetap diterima untuk kompatibilitas.
 */
class WishlistController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()
            ->wishlists()
            ->with([
                'destination.category',
                'destinationRef',
            ])
            ->latest()
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'destination_id' => ['required_without:destination_ref_id', 'nullable', 'exists:destinations,id'],
            'destination_ref_id' => ['required_without:destination_id', 'nullable', 'exists:destination_refs,id'],
        ]);

        $wishlist = Wishlist::firstOrCreate([
            'user_id' => $request->user()->id,
            'destination_id' => $data['destination_id'] ?? null,
            'destination_ref_id' => $data['destination_ref_id'] ?? null,
        ]);

        return response()->json($wishlist->load(['destination', 'destinationRef']), 201);
    }

    /**
     * POST /api/wishlist/toggle
     * Body: {destination_ref_id} untuk katalog Pemkab, atau {destination_id} lokal.
     */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'destination_id' => ['required_without:destination_ref_id', 'nullable', 'exists:destinations,id'],
            'destination_ref_id' => ['required_without:destination_id', 'nullable', 'exists:destination_refs,id'],
        ]);

        $query = Wishlist::where('user_id', $request->user()->id);

        if (! empty($data['destination_ref_id'])) {
            $query->where('destination_ref_id', $data['destination_ref_id']);
        } else {
            $query->where('destination_id', $data['destination_id']);
        }

        $existing = $query->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['wishlisted' => false]);
        }

        Wishlist::create([
            'user_id' => $request->user()->id,
            'destination_id' => $data['destination_id'] ?? null,
            'destination_ref_id' => $data['destination_ref_id'] ?? null,
        ]);

        return response()->json(['wishlisted' => true]);
    }

    /** DELETE /api/wishlist/ref/{ref} */
    public function destroyByRef(Request $request, DestinationRef $ref)
    {
        Wishlist::where('user_id', $request->user()->id)
            ->where('destination_ref_id', $ref->id)
            ->delete();

        return response()->json(['message' => 'Removed from wishlist.']);
    }

    /** DELETE /api/wishlist/{destination} — kompatibilitas lokal. */
    public function destroy(Request $request, Destination $destination)
    {
        Wishlist::where('user_id', $request->user()->id)
            ->where('destination_id', $destination->id)
            ->delete();

        return response()->json(['message' => 'Removed from wishlist.']);
    }
}