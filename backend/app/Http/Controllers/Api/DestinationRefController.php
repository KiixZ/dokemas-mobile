<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DestinationRef;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menjembatani destinasi katalog API Pemkab (live) dengan relasi lokal
 * (review, wishlist, itinerary).
 *
 * Katalog tidak pernah disalin: baris dibuat hanya saat user berinteraksi
 * dengan satu destinasi, memakai `upstream_id` milik Pemkab sebagai kunci.
 */
class DestinationRefController extends Controller
{
    /**
     * POST /api/destination-refs
     *
     * Body: {upstream_id, name, image_url?, category_name?, sub_category_name?,
     *        latitude?, longitude?}
     *
     * Idempotent: memanggil ulang dengan upstream_id yang sama mengembalikan
     * baris yang sudah ada (nama/gambar diperbarui bila berubah).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'upstream_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'sub_category_name' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $ref = DestinationRef::firstOrNew(['upstream_id' => $data['upstream_id']]);

        $ref->fill([
            'name' => $data['name'],
            'image_url' => $data['image_url'] ?? $ref->image_url,
            'category_name' => $data['category_name'] ?? $ref->category_name,
            'sub_category_name' => $data['sub_category_name'] ?? $ref->sub_category_name,
            'latitude' => $data['latitude'] ?? $ref->latitude,
            'longitude' => $data['longitude'] ?? $ref->longitude,
            'synced_at' => now(),
        ]);

        $created = ! $ref->exists;
        $ref->save();

        return response()->json([
            'id' => $ref->id,
            'upstream_id' => $ref->upstream_id,
            'name' => $ref->name,
            'created' => $created,
        ], $created ? 201 : 200);
    }

    /** GET /api/destination-refs/{upstream_id} */
    public function show(int $upstreamId): JsonResponse
    {
        $ref = DestinationRef::where('upstream_id', $upstreamId)->first();

        if (! $ref) {
            return response()->json(['message' => 'Destinasi belum terdaftar.'], 404);
        }

        return response()->json($ref);
    }

    /**
     * POST /api/destination-refs/bulk
     *
     * Resolve banyak destinasi sekaligus — dipakai halaman wishlist/favorit
     * atau saat menampilkan daftar riwayat.
     * Body: {items: [{upstream_id, name, ...}]}
     */
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:100'],
            'items.*.upstream_id' => ['required', 'integer', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.image_url' => ['nullable', 'string', 'max:500'],
            'items.*.category_name' => ['nullable', 'string', 'max:100'],
            'items.*.sub_category_name' => ['nullable', 'string', 'max:100'],
        ]);

        $result = [];
        foreach ($data['items'] as $item) {
            $ref = DestinationRef::firstOrNew(['upstream_id' => $item['upstream_id']]);
            $ref->fill([
                'name' => $item['name'],
                'image_url' => $item['image_url'] ?? $ref->image_url,
                'category_name' => $item['category_name'] ?? $ref->category_name,
                'sub_category_name' => $item['sub_category_name'] ?? $ref->sub_category_name,
                'synced_at' => now(),
            ])->save();

            $result[] = [
                'id' => $ref->id,
                'upstream_id' => $ref->upstream_id,
                'name' => $ref->name,
            ];
        }

        return response()->json(['data' => $result]);
    }
}