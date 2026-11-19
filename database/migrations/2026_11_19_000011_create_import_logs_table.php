<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_file', 255);
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('dibuat')->default(0);
            $table->unsignedInteger('diperbarui')->default(0);
            $table->unsignedInteger('gagal')->default(0);
            $table->json('error_detail')->nullable()->comment('[{baris, pesan}]');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
