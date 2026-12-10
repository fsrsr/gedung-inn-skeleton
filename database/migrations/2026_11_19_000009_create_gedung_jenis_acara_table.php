<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung_jenis_acara', function (Blueprint $table) {
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            // RESTRICT: jenis acara yang masih dipakai gedung tidak bisa dihapus (FR-31)
            $table->foreignId('jenis_acara_id')->constrained('jenis_acara')->restrictOnDelete();

            $table->primary(['gedung_id', 'jenis_acara_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung_jenis_acara');
    }
};
