<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gangguan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('titik_jaringan_id')->nullable()->constrained('titik_jaringan')->nullOnDelete();
            $table->date('tanggal');
            $table->string('dp_nama');
            $table->string('penyebab');
            $table->decimal('durasi_jam', 5, 1);
            $table->string('status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gangguan');
    }
};
