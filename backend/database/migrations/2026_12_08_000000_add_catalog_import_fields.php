<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('upstream_id')->nullable()->unique();
            $table->string('image_url', 500)->nullable();
        });
        Schema::create('catalog_sub_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('upstream_id')->unique();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->timestamps();
        });
        Schema::table('destinations', function (Blueprint $table) {
            $table->unsignedBigInteger('upstream_id')->nullable()->unique();
            $table->foreignId('catalog_sub_category_id')->nullable()->constrained('catalog_sub_categories')->nullOnDelete();
            $table->json('catalog_payload')->nullable();
        });
        Schema::create('catalog_banners', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('upstream_id')->unique();
            $table->string('image_url', 500);
            $table->string('link', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_banners');
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catalog_sub_category_id');
            $table->dropColumn(['upstream_id', 'catalog_payload']);
        });
        Schema::dropIfExists('catalog_sub_categories');
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['upstream_id', 'image_url']));
    }
};
