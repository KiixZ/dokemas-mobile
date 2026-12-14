<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function categories()
    {
        // Only categories published with an icon by the catalog endpoint; imported
        // destinations can reference additional hidden categories without showing them in the app.
        return response()->json(['data' => Category::whereNotNull('upstream_id')->whereNotNull('image_url')->orderBy('id')->get()->map(fn ($c) => [
            'id' => (string) $c->upstream_id, 'nama' => $c->name, 'slug' => $c->slug, 'gambar' => $c->image_url,
        ])]);
    }

    public function subCategories(Request $request)
    {
        $query = DB::table('catalog_sub_categories as s')->join('categories as c', 'c.id', '=', 's.category_id');
        if ($request->filled('kategori_id')) $query->where('c.upstream_id', $request->integer('kategori_id'));
        return response()->json(['data' => $query->orderBy('s.id')->get(['s.upstream_id as id', 'c.upstream_id as kategori_id', 's.name as nama', 's.image_url as gambar', 's.slug'])]);
    }

    public function banners()
    {
        return response()->json(['data' => DB::table('catalog_banners')->where('is_active', true)->orderBy('id')->get(['upstream_id as id', 'image_url as gambar', 'link'])]);
    }

    public function destinations(Request $request)
    {
        $query = Destination::with('category')->whereNotNull('upstream_id');
        if ($request->filled('category_id')) $query->whereHas('category', fn ($q) => $q->where('upstream_id', $request->integer('category_id')));
        if ($request->filled('sub_category_id')) $query->whereHas('catalogSubCategory', fn ($q) => $q->where('upstream_id', $request->integer('sub_category_id')));
        $items = $query->orderBy('id')->get();
        return response()->json(['data' => $items->map(fn ($d) => $this->listItem($d))]);
    }

    public function nearby(Request $request)
    {
        $data = $request->validate(['latitude' => ['required', 'numeric', 'between:-90,90'], 'longitude' => ['required', 'numeric', 'between:-180,180'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $lat = (float) $data['latitude'];
        $lon = (float) $data['longitude'];
        // ponytail: sort in memory for this small catalog; use a spatial index if it grows large.
        $items = Destination::with('category')->whereNotNull('upstream_id')->whereNotNull('latitude')->whereNotNull('longitude')->get()
            ->map(function ($d) use ($lat, $lon) {
                $a = sin(deg2rad(((float) $d->latitude - $lat) / 2)) ** 2
                    + cos(deg2rad($lat)) * cos(deg2rad((float) $d->latitude))
                    * sin(deg2rad(((float) $d->longitude - $lon) / 2)) ** 2;
                $d->distance_km = 6371 * 2 * asin(min(1, sqrt($a)));
                return $d;
            })->sortBy('distance_km')->forPage((int) ($data['page'] ?? 1), (int) ($data['per_page'] ?? 10));
        return response()->json(['data' => $items->values()->map(fn ($d) => $this->listItem($d) + ['jarak' => number_format($d->distance_km, 2).' Km'])]);
    }

    public function detail(int $upstreamId)
    {
        $destination = Destination::where('upstream_id', $upstreamId)->firstOrFail();
        $payload = $destination->catalog_payload ?? [];
        $payload['nama'] = $destination->name;
        $payload['deskripsi'] = $destination->description;
        $payload['alamat'] = $destination->address;
        $payload['latitude'] = $destination->latitude;
        $payload['longitude'] = $destination->longitude;
        $payload['no_telp'] = $destination->phone;
        $payload['gambar'] = $destination->thumbnail_url ?: ($payload['gambar'] ?? null);
        $payload['rating'] = $destination->rating_count > 0 ? number_format($destination->rating_avg, 1, '.', '') : null;
        if ($destination->images()->exists()) {
            $payload['gallery'] = $destination->images->map(fn ($image) => ['gambar' => $image->image_url])->all();
        }
        return response()->json(['data' => $payload]);
    }

    private function listItem(Destination $d): array
    {
        $payload = $d->catalog_payload ?? [];
        return [
            'id' => (string) $d->upstream_id,
            'nama' => $d->name,
            'gambar' => $d->thumbnail_url ?: ($payload['gambar'] ?? null),
            'deskripsi' => $d->description,
            'sub_kategori_id' => (string) ($payload['sub_kategori_id'] ?? ''),
            'kategori' => ['nama' => $d->category->name],
            'sub_kategori' => $payload['sub_kategori'] ?? null,
            'pengelola_objek' => $payload['pengelola_objek'] ?? null,
            'is_pemda' => $payload['is_pemda'] ?? '0',
            // Rating rata-rata dari ulasan publik (null bila belum ada ulasan).
            'rating' => $d->rating_count > 0 ? number_format($d->rating_avg, 1, '.', '') : null,
            // Needed by the app for distance sort and route directions.
            'latitude' => $d->latitude,
            'longitude' => $d->longitude,
        ];
    }
}
