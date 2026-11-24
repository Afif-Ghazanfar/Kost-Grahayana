<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('type', 30);                     // Standar | Deluxe | Premium
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('size_m2')->nullable();
            $table->text('facilities')->nullable();          // dipisah koma
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->string('status', 20)->default('tersedia')->index(); // tersedia | booking | terisi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
