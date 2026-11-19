<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BR-03: tidak ada kolom IP, user agent, atau data pengunjung.
        Schema::create('klik_kontak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')->constrained('gedung')->cascadeOnDelete();
            $table->enum('kanal', ['booking', 'website', 'whatsapp', 'telepon', 'instagram']);
            $table->boolean('dengan_estimasi')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['gedung_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klik_kontak');
    }
};
