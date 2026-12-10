<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gambar_gedung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('caption', 150)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->timestamps();

            $table->index(['gedung_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gambar_gedung');
    }
};
