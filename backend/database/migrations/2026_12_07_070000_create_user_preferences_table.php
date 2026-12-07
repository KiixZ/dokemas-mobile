<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preferensi wisatawan dari onboarding ala Spotify.
     *
     * Disimpan berdasarkan **taksonomi live API Pemkab** (upstream id), bukan
     * foreign key ke tabel destinations lokal, supaya katalog tetap dinamis:
     * destinasi baru dari Pemkab langsung ikut preferensi tanpa perlu sync.
     */
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Kategori upstream, mis. 6 = Objek Wisata, 9 = Oleh-oleh.
            $table->unsignedInteger('upstream_category_id');
            $table->string('category_name', 100);
            $table->string('category_slug', 100)->nullable();

            // Sub kategori upstream (nullable: user boleh pilih kategori saja).
            $table->unsignedInteger('upstream_sub_category_id')->nullable();
            $table->string('sub_category_name', 100)->nullable();

            $table->timestamps();

            // Satu kombinasi kategori+sub hanya boleh sekali per user.
            $table->unique(
                ['user_id', 'upstream_category_id', 'upstream_sub_category_id'],
                'user_preferences_unique'
            );
            $table->index(['user_id', 'upstream_category_id']);
        });

        // Tandai user sudah menyelesaikan onboarding preferensi.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('preferences_completed_at')->nullable()->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('preferences_completed_at');
        });

        Schema::dropIfExists('user_preferences');
    }
};