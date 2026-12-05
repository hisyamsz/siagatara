<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watched_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100);
            $table->string('adm4_code', 20);
            $table->string('province');
            $table->string('regency');
            $table->string('district');
            $table->string('village');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('weather_cache_json')->nullable();
            $table->timestamp('weather_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'adm4_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watched_locations');
    }
};
