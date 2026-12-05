<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('alert_hash', 64)->unique();
            $table->string('title');
            $table->string('province')->index();
            $table->text('description');
            $table->string('source_url', 500);
            $table->dateTime('published_at')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('synced_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_alerts');
    }
};
