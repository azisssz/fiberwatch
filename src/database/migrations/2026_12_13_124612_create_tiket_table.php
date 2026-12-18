<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiket', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->foreignId('ont_id')->constrained('ont')->cascadeOnDelete();
            $table->foreignId('peringatan_id')->nullable()->constrained('peringatan')->nullOnDelete();
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('masalah');
            $table->string('status')->default('baru');
            $table->timestamp('ditugaskan_pada')->nullable();
            $table->timestamp('dikerjakan_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiket');
    }
};
