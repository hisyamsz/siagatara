<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['bmkg_gempa', 'bmkg_nowcast', 'bmkg_cuaca']);
            $table->enum('triggered_by', ['system', 'user', 'admin', 'artisan']);
            $table->enum('status', ['success', 'failed']);
            $table->integer('records_synced')->default(0);
            $table->integer('http_status')->nullable();
            $table->integer('duration_ms');
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['source', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
