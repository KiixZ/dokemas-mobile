<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Destination;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ImportPemkabCatalog extends Command
{
    protected $signature = 'catalog:import {--api-key= : Pemkab X-API-KEY (or DOLAN_API_KEY environment variable)}';

    protected $description = 'Import Pemkab catalog into local categories, destinations and banners';

    private string $key;

    private function fetch(string $path, array $query = []): array
    {
        $response = Http::baseUrl('https://tiket-dolanbanyumas.banyumaskab.go.id')
            ->acceptJson()->withHeaders([
                'X-API-KEY' => $this->key,
                'X-Timestamp' => (string) time(),
                'User-Agent' => 'okhttp/4.12.0',
            ])->timeout(30)->retry(3, 1000)->get($path, $query)->throw()->json();

        if (! is_array($response) || ! is_array($response['data'] ?? null) || ($response['status'] ?? null) === false) {
            throw new RuntimeException("Invalid catalog response: {$path}");
        }

        return $response['data'];
    }

    public function handle(): int
    {
        $this->key = (string) ($this->option('api-key') ?: getenv('DOLAN_API_KEY'));
        if ($this->key === '') {
            $this->error('Set DOLAN_API_KEY or pass --api-key.');
            return self::FAILURE;
        }

        try {
            $categories = $this->fetch('/api/mobile/objek/kategori');
            $categoryIds = [];
            foreach ($categories as $item) {
                $upstreamId = (int) $item['id'];
                $category = Category::firstOrNew(['upstream_id' => $upstreamId]);
                $category->fill([
                    'name' => $item['nama'],
                    'slug' => $category->exists ? $category->slug : $this->uniqueSlug($item['slug'] ?? $item['nama'], $upstreamId),
                    'image_url' => $item['gambar'] ?? null,
                ])->save();
                $categoryIds[$upstreamId] = $category->id;
            }
            $this->info('Categories: '.count($categoryIds));

            $subCategoryIds = [];
            foreach ($categoryIds as $upstreamId => $localId) {
                foreach ($this->fetch('/api/mobile/objek/sub_kategori', ['kategori_id' => $upstreamId]) as $item) {
                    $id = (int) $item['id'];
                    DB::table('catalog_sub_categories')->updateOrInsert(['upstream_id' => $id], [
                        'category_id' => $localId,
                        'name' => $item['nama'],
                        'slug' => $item['slug'] ?? null,
                        'image_url' => $item['gambar'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $subCategoryIds[$id] = DB::table('catalog_sub_categories')->where('upstream_id', $id)->value('id');
                }
            }
            $this->info('Sub-categories: '.count($subCategoryIds));

            foreach ($this->fetch('/api/mobile/banner/list') as $item) {
                DB::table('catalog_banners')->updateOrInsert(['upstream_id' => (int) $item['id']], [
                    'image_url' => $item['gambar'],
                    'link' => $item['link'] ?? null,
                    'is_active' => ($item['is_aktif'] ?? 'YA') === 'YA',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $items = $this->fetch('/api/mobile/objek/list');
            $this->info('Destinations to import: '.count($items));
            $imported = 0;
            foreach ($items as $item) {
                $id = (int) $item['id'];
                $categoryId = (int) ($item['sub_kategori']['kategori_id'] ?? 0);
                if ($categoryId === 24 && preg_match('/(?<!\d)(?:19|20)\d{2}(?!\d)/', $item['nama'], $year)
                    && (int) $year[0] < (int) date('Y')) {
                    continue;
                }
                // Preserve upstream ID; review/wishlist/itinerary destination_refs still point to it.
                $detail = $this->fetch('/api/mobile/objek/detail', ['id' => $id]);
                if (! isset($detail['id'])) {
                    $this->warn("Skipping missing detail {$id}");
                    continue;
                }
                $categoryId = (int) ($detail['kategori_id'] ?? $item['sub_kategori']['kategori_id'] ?? 0);
                if (! isset($categoryIds[$categoryId])) {
                    // A few entries reference categories hidden from the category endpoint.
                    $name = $item['kategori']['nama'] ?? 'Lainnya';
                    $category = Category::firstOrNew(['upstream_id' => $categoryId]);
                    $category->fill([
                        'name' => $name,
                        'slug' => $category->exists ? $category->slug : $this->uniqueSlug($name, $categoryId),
                    ])->save();
                    $categoryIds[$categoryId] = $category->id;
                }
                $subId = (int) ($detail['sub_kategori_id'] ?? 0);
                if ($subId > 0 && ! isset($subCategoryIds[$subId])) {
                    $subName = $detail['sub_kategori']['nama'] ?? $item['sub_kategori']['nama'] ?? 'Lainnya';
                    DB::table('catalog_sub_categories')->updateOrInsert(['upstream_id' => $subId], [
                        'category_id' => $categoryIds[$categoryId],
                        'name' => $subName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $subCategoryIds[$subId] = DB::table('catalog_sub_categories')->where('upstream_id', $subId)->value('id');
                }
                $destination = Destination::firstOrNew(['upstream_id' => $id]);
                $destination->fill([
                    'category_id' => $categoryIds[$categoryId],
                    'catalog_sub_category_id' => $subCategoryIds[$subId] ?? null,
                    'name' => $detail['nama'],
                    'slug' => $destination->exists ? $destination->slug : $this->uniqueSlug($detail['slug'] ?? $detail['nama'], $id),
                    'description' => $detail['deskripsi'] ?? $detail['deskripsi_android'] ?? null,
                    'address' => $detail['alamat'] ?? null,
                    'latitude' => $this->coordinate($detail['latitude'] ?? null, 90),
                    'longitude' => $this->coordinate($detail['longitude'] ?? null, 180),
                    'phone' => $detail['no_telp'] ?? null,
                    'catalog_payload' => $detail,
                ])->save();
                $imported++;
                if ($imported % 25 === 0) $this->info("Imported {$imported} destinations");
                usleep(200000);
            }
            $this->info("Complete: {$imported} destinations.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import stopped: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function uniqueSlug(string $name, int $id): string
    {
        return Str::slug($name).'-pemkab-'.$id;
    }

    private function coordinate(mixed $value, int $limit): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));
        return is_numeric($value) && abs((float) $value) <= $limit ? (float) $value : null;
    }
}
