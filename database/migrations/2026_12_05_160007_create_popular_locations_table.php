<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('popular_locations', function (Blueprint $table) {
            $table->id();
            $table->string('label', 100);
            $table->string('adm4_code', 20)->unique();
            $table->string('province');
            $table->string('regency');
            $table->string('district');
            $table->string('village');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popular_locations');
    }
};
