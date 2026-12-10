<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung_fasilitas', function (Blueprint $table) {
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            // RESTRICT: fasilitas yang masih dipakai gedung tidak bisa dihapus (FR-31)
            $table->foreignId('fasilitas_id')->constrained('fasilitas')->restrictOnDelete();
            $table->string('keterangan', 150)->nullable();

            $table->primary(['gedung_id', 'fasilitas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung_fasilitas');
    }
};
