<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jalur_kabel', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->unsignedInteger('core')->nullable();
            $table->string('folder')->nullable();
            $table->string('keterangan')->nullable();
            $table->json('koordinat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jalur_kabel');
    }
};
