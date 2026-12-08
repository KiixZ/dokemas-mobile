<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_idempotent_and_catalog_preserves_upstream_ids(): void
    {
        Http::fake([
            '*/objek/kategori' => Http::response(['data' => [['id' => '6', 'nama' => 'Objek Wisata', 'slug' => 'wisata', 'gambar' => 'https://example.test/wisata.png']]]),
            '*/objek/sub_kategori*' => Http::response(['data' => [['id' => '25', 'kategori_id' => '6', 'nama' => 'Alam', 'slug' => 'alam']]]),
            '*/banner/list' => Http::response(['data' => [['id' => '1', 'gambar' => 'https://example.test/banner.jpg', 'is_aktif' => 'YA']]]),
            '*/objek/list' => Http::response(['data' => [
                ['id' => '484', 'nama' => 'Curug', 'sub_kategori' => ['kategori_id' => '6']],
                ['id' => '485', 'nama' => 'Festival 2024', 'sub_kategori' => ['kategori_id' => '24']],
            ]]),
            '*/objek/detail*' => Http::response(['data' => ['id' => '484', 'kategori_id' => '6', 'sub_kategori_id' => '25', 'nama' => 'Curug', 'slug' => 'curug', 'gambar' => 'https://example.test/a.jpg', 'latitude' => '-7,5386902', 'longitude' => '109,1411913', 'gallery' => []]]),
        ]);

        $this->artisan('catalog:import', ['--api-key' => 'test'])->assertExitCode(0);
        $this->artisan('catalog:import', ['--api-key' => 'test'])->assertExitCode(0);
        $this->assertSame(1, Destination::where('upstream_id', 484)->count());
        $this->assertSame(0, Destination::where('upstream_id', 485)->count());
        $this->assertEqualsWithDelta(-7.5386902, Destination::where('upstream_id', 484)->value('latitude'), 0.0000001);
        $this->assertEqualsWithDelta(109.1411913, Destination::where('upstream_id', 484)->value('longitude'), 0.0000001);
        \App\Models\Category::create(['upstream_id' => 15, 'name' => 'Toko Modern', 'slug' => 'toko-modern-pemkab-15']);
        $this->assertCount(1, $this->getJson('/api/catalog/categories')->assertOk()->json('data'));
        $this->getJson('/api/catalog/categories')->assertOk()->assertJsonPath('data.0.id', '6');
        $this->getJson('/api/catalog/sub-categories?kategori_id=6')->assertOk()->assertJsonPath('data.0.id', 25);
        $this->getJson('/api/catalog/destinations?category_id=6')->assertOk()->assertJsonPath('data.0.id', '484');
        $this->getJson('/api/catalog/destinations/484')->assertOk()->assertJsonPath('data.id', '484');
        $destination = Destination::where('upstream_id', 484)->firstOrFail();
        $destination->update(['name' => 'Curug Baru']);
        $this->getJson('/api/catalog/destinations/484')->assertOk()->assertJsonPath('data.nama', 'Curug Baru');
        $this->getJson('/api/catalog/destinations')->assertOk()->assertJsonPath('data.0.nama', 'Curug Baru');
        $this->getJson('/api/catalog/nearby?latitude=-7.42&longitude=109.23')->assertOk()->assertJsonPath('data.0.id', '484');
    }
}
