<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Preferensi wisata dari onboarding ala Spotify.
 *
 * Menyimpan pilihan kategori/sub-kategori berdasarkan **taksonomi live API
 * Pemkab** (upstream id), sehingga katalog tetap dinamis: destinasi baru dari
 * Pemkab otomatis masuk ke preferensi tanpa sync data.
 */
class PreferenceController extends Controller
{
    /** GET /api/me/preferences */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $preferences = $user->preferences()
            ->orderBy('upstream_category_id')
            ->orderBy('upstream_sub_category_id')
            ->get();

        return response()->json([
            'completed' => $user->hasCompletedPreferences(),
            'completed_at' => $user->preferences_completed_at,
            'data' => $preferences,
        ]);
    }

    /**
     * PUT /api/me/preferences
     *
     * Body:
     * {
     *   "preferences": [
     *     {"upstream_category_id": 6, "category_name": "Objek Wisata",
     *      "category_slug": "objek-wisata",
     *      "upstream_sub_category_id": 25, "sub_category_name": "Wisata Alam"},
     *     {"upstream_category_id": 9, "category_name": "Oleh-oleh"}
     *   ]
     * }
     *
     * Mengganti seluruh preferensi (idempotent), lalu menandai onboarding selesai.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Minat opsional: array kosong = pengguna melewati onboarding ("Lewati").
            'preferences' => ['present', 'array', 'max:20'],
            'preferences.*.upstream_category_id' => ['required', 'integer', 'min:1'],
            'preferences.*.category_name' => ['required', 'string', 'max:100'],
            'preferences.*.category_slug' => ['nullable', 'string', 'max:100'],
            'preferences.*.upstream_sub_category_id' => ['nullable', 'integer', 'min:1'],
            'preferences.*.sub_category_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            $user->preferences()->delete();

            // Dedupe: satu user tidak boleh punya kombinasi kategori+sub ganda.
            $seen = [];
            foreach ($data['preferences'] as $item) {
                $key = $item['upstream_category_id'].':'.($item['upstream_sub_category_id'] ?? 'all');
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $user->preferences()->create([
                    'upstream_category_id' => $item['upstream_category_id'],
                    'category_name' => $item['category_name'],
                    'category_slug' => $item['category_slug'] ?? null,
                    'upstream_sub_category_id' => $item['upstream_sub_category_id'] ?? null,
                    'sub_category_name' => $item['sub_category_name'] ?? null,
                ]);
            }

            $user->forceFill(['preferences_completed_at' => now()])->save();
        });

        return response()->json([
            'message' => 'Preferensi disimpan.',
            'completed' => true,
            'data' => $user->preferences()->get(),
        ]);
    }

    /** DELETE /api/me/preferences — reset onboarding (untuk uji coba). */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->preferences()->delete();
        $user->forceFill(['preferences_completed_at' => null])->save();

        return response()->json(['message' => 'Preferensi dihapus.', 'completed' => false]);
    }
}