<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peringatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ont_id')->constrained('ont')->cascadeOnDelete();
            $table->string('jenis');
            $table->string('status')->default('aktif');
            $table->text('pesan');
            $table->timestamp('terdeteksi_pada');
            $table->timestamp('diselesaikan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan');
    }
};
