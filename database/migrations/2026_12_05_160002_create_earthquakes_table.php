<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('earthquakes', function (Blueprint $table) {
            $table->id();
            $table->string('event_hash', 64)->unique();
            $table->dateTime('occurred_at')->index();
            $table->decimal('magnitude', 4, 2)->index();
            $table->integer('depth_km');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('region');
            $table->string('potential')->nullable();
            $table->string('felt_mmi')->nullable();
            $table->enum('source_type', ['auto', 'terkini', 'dirasakan'])->index();
            $table->timestamp('synced_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('earthquakes');
    }
};
