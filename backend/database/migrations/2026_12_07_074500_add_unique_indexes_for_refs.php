<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wishlists', function (Blueprint $table) {
            $table->unique(['user_id', 'destination_ref_id'], 'wishlists_user_ref_unique');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'destination_ref_id'],
                'reviews_user_ref_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('wishlists', function (Blueprint $table) {
            $table->dropUnique('wishlists_user_ref_unique');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_user_ref_unique');
        });
    }
};