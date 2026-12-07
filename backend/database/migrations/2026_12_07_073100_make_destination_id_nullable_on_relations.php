<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Relasi lokal (review/wishlist/itinerary) menjadi opsional terhadap
     * `destinations` lokal, karena sumber utamanya kini `destination_refs`
     * (katalog live API Pemkab).
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable()->change();
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable()->change();
        });

        Schema::table('itinerary_items', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable(false)->change();
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable(false)->change();
        });

        Schema::table('itinerary_items', function (Blueprint $table) {
            $table->foreignId('destination_id')->nullable(false)->change();
        });
    }
};