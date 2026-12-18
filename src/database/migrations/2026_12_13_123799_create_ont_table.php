<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ont', function (Blueprint $table) {
            $table->id();
            $table->foreignId('titik_jaringan_id')->constrained('titik_jaringan')->cascadeOnDelete();
            $table->string('kode');
            $table->decimal('rx', 5, 1)->nullable();
            $table->decimal('tx', 5, 1)->nullable();
            $table->string('status_khusus')->nullable();
            $table->decimal('dl', 6, 1)->default(0);
            $table->decimal('ul', 6, 1)->default(0);
            $table->timestamps();
            $table->index('kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ont');
    }
};
