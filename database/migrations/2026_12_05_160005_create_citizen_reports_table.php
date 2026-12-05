<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citizen_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('earthquake_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('weather_alert_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('category', ['gempa', 'banjir', 'angin_kencang', 'hujan_ekstrem', 'longsor'])->index();
            $table->enum('severity', ['rendah', 'sedang', 'tinggi']);
            $table->string('location_name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('description');
            $table->enum('status', ['pending', 'verified', 'rejected', 'resolved'])->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citizen_reports');
    }
};
