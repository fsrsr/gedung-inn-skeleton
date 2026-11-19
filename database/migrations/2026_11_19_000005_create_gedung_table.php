<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->foreignId('kecamatan_id')->constrained('kecamatan')->restrictOnDelete();

            $table->string('nama', 150);
            $table->string('slug', 170)->unique();
            $table->text('alamat');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->unsignedInteger('kapasitas_min')->nullable();
            $table->unsignedInteger('kapasitas_max');

            // Uang: integer rupiah. NULL = harga by request.
            $table->decimal('harga_mulai', 12, 0)->nullable();
            $table->enum('satuan_harga', ['jam', 'sesi', 'hari', 'paket'])->nullable()
                ->comment('Wajib jika harga_mulai terisi (divalidasi di aplikasi)');
            $table->unsignedTinyInteger('durasi_sesi_jam')->nullable()
                ->comment('Wajib jika satuan_harga = sesi');
            $table->unsignedSmallInteger('durasi_minimal')->default(1)
                ->comment('Minimal sewa dalam satuan harga');

            $table->text('deskripsi')->nullable();

            // Kanal kontak (BR-02). Nomor format 62xxx tanpa +.
            $table->string('kontak_nama', 100)->nullable();
            $table->string('kontak_wa', 20)->nullable();
            $table->string('kontak_telepon', 20)->nullable();
            $table->string('url_booking', 255)->nullable();
            $table->string('url_website', 255)->nullable();
            $table->string('instagram', 60)->nullable()->comment('Username tanpa @');

            // Asal dan kesegaran data
            $table->string('sumber_data', 255)->nullable()->comment('URL sumber (OSM / situs resmi)');
            $table->string('sumber_id', 50)->nullable()->unique()->comment('Kunci upsert import, contoh osm:way/123456');
            $table->date('terakhir_diverifikasi')->nullable();

            $table->enum('status', ['draft', 'publish'])->default('draft');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'kapasitas_max']);
            $table->index(['status', 'harga_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung');
    }
};
