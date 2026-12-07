<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Penunjuk" destinasi katalog Pemkab untuk relasi lokal.
     *
     * Katalog tetap 100% live dari API Pemkab (tidak disalin). Baris di sini
     * dibuat **hanya saat user berinteraksi** (review / wishlist / itinerary)
     * dan menyimpan `upstream_id` milik Pemkab sebagai kunci.
     */
    public function up(): void
    {
        Schema::create('destination_refs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('upstream_id')->unique();
            $table->string('name');
            $table->string('image_url', 500)->nullable();
            $table->string('category_name', 100)->nullable();
            $table->string('sub_category_name', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('name');
        });

        // Tambah kolom referensi opsional ke tabel relasi yang sudah ada.
        // destination_id lama tetap dipakai untuk destinasi lokal.
        foreach (['reviews', 'wishlists', 'itinerary_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('destination_ref_id')
                    ->nullable()
                    ->after('destination_id')
                    ->constrained('destination_refs')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['reviews', 'wishlists', 'itinerary_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('destination_ref_id');
            });
        }

        Schema::dropIfExists('destination_refs');
    }
};