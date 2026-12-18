<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembacaan_ont', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ont_id')->constrained('ont')->cascadeOnDelete();
            $table->decimal('rx', 5, 1)->nullable();
            $table->decimal('tx', 5, 1)->nullable();
            $table->decimal('dl', 6, 1)->default(0);
            $table->decimal('ul', 6, 1)->default(0);
            $table->string('status');
            $table->timestamp('diukur_pada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembacaan_ont');
    }
};
