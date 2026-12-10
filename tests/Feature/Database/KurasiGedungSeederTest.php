<?php

namespace Tests\Feature\Database;

use App\Models\Gedung;
use App\Services\GedungImportService;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Database\Seeders\KurasiGedungSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** S1-5: seeder sementara dari CSV kurasi (fixture berisi nama fiktif). */
class KurasiGedungSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);

        config([
            'kurasi.csv' => base_path('tests/Fixtures/kurasi/kurasi.csv'),
            'kurasi.foto_dir' => base_path('tests/Fixtures/kurasi/foto'),
        ]);
    }

    public function test_hanya_baris_lengkap_dan_tanpa_harga_yang_dimasukkan(): void
    {
        $this->seed(KurasiGedungSeeder::class);

        $this->assertEqualsCanonicalizing(['osm:way/1', 'osm:way/2'], Gedung::pluck('sumber_id')->all());
    }

    public function test_baris_lengkap_dinormalisasi_dan_dipublish(): void
    {
        $this->seed(KurasiGedungSeeder::class);

        $g = Gedung::where('sumber_id', 'osm:way/1')->with(['kategori', 'kecamatan', 'jenisAcara', 'fasilitas', 'gambar'])->firstOrFail();

        $this->assertSame('publish', $g->status);
        $this->assertSame('Gedung Serbaguna', $g->kategori->nama);
        $this->assertSame('Coblong', $g->kecamatan->nama);
        $this->assertSame(15_000_000, $g->harga_mulai);
        $this->assertSame('sesi', $g->satuan_harga);
        $this->assertSame(6, $g->durasi_sesi_jam);
        $this->assertSame('6281200000001', $g->kontak_wa);
        $this->assertSame('contohlengkap', $g->instagram);
        $this->assertSame(today()->toDateString(), $g->terakhir_diverifikasi->toDateString());
        $this->assertEqualsCanonicalizing(['pernikahan', 'wisuda'], $g->jenisAcara->pluck('slug')->all());
        $this->assertCount(3, $g->fasilitas);

        $this->assertCount(2, $g->gambar);
        $this->assertTrue($g->gambar[0]->is_cover);
        $this->assertSame('Sumber foto: Situs resmi pengelola', $g->gambar[0]->caption);
        $this->assertMatchesRegularExpression('#^gedung/[A-Za-z0-9]{40}\.png$#', $g->gambar[0]->path);
        Storage::disk('public')->assertExists($g->gambar[0]->path);
    }

    public function test_gedung_tanpa_foto_masuk_sebagai_draft(): void
    {
        $this->seed(KurasiGedungSeeder::class);

        $g = Gedung::where('sumber_id', 'osm:way/2')->firstOrFail();

        $this->assertSame('draft', $g->status);
        $this->assertNull($g->harga_mulai);
        $this->assertNull($g->satuan_harga);
        $this->assertSame('62222500000', $g->kontak_telepon);
    }

    public function test_dijalankan_ulang_memperbarui_tanpa_duplikat_gedung_maupun_foto(): void
    {
        $this->seed(KurasiGedungSeeder::class);
        $slug = Gedung::where('sumber_id', 'osm:way/1')->value('slug');
        Gedung::where('sumber_id', 'osm:way/1')->update(['kapasitas_max' => 1]);

        $this->seed(KurasiGedungSeeder::class);

        $this->assertSame(2, Gedung::withTrashed()->count());
        $g = Gedung::where('sumber_id', 'osm:way/1')->withCount('gambar')->firstOrFail();
        $this->assertSame(500, $g->kapasitas_max);
        $this->assertSame(2, $g->gambar_count);
        $this->assertSame($slug, $g->slug);
    }

    public function test_dijalankan_ulang_tidak_mengubah_tanggal_verifikasi(): void
    {
        $this->seed(KurasiGedungSeeder::class);
        Gedung::where('sumber_id', 'osm:way/1')->update(['terakhir_diverifikasi' => '2026-01-15']);

        $this->travel(10)->days();
        $this->seed(KurasiGedungSeeder::class);

        $this->assertSame('2026-01-15', Gedung::where('sumber_id', 'osm:way/1')->first()->terakhir_diverifikasi->toDateString());
    }

    public function test_durasi_minimal_mengikuti_aturan_satuan(): void
    {
        $service = app(GedungImportService::class);
        $dasar = [
            'kategori' => 'Gedung Serbaguna', 'kecamatan' => 'Andir', 'alamat' => 'Jl. Contoh',
            'kapasitas_max' => '200', 'jenis_acara' => 'Rapat', 'kontak_wa' => '081200000001',
        ];

        $laporan = $service->import([
            2 => $dasar + ['nama' => 'Aula Contoh Jam Empat', 'harga_mulai' => '500000', 'satuan_harga' => 'jam', 'durasi_minimal' => '4'],
            3 => $dasar + ['nama' => 'Aula Contoh Jam Kosong', 'harga_mulai' => '500000', 'satuan_harga' => 'jam', 'durasi_minimal' => ''],
            4 => $dasar + ['nama' => 'Aula Contoh Paket', 'harga_mulai' => '30000000', 'satuan_harga' => 'paket', 'durasi_minimal' => '5'],
            5 => $dasar + ['nama' => 'Aula Contoh Tanpa Harga', 'durasi_minimal' => '3'],
            6 => $dasar + ['nama' => 'Aula Contoh Kelamaan', 'harga_mulai' => '500000', 'satuan_harga' => 'hari', 'durasi_minimal' => '31'],
        ]);

        $durasi = Gedung::pluck('durasi_minimal', 'nama');
        $this->assertSame(4, $durasi['Aula Contoh Jam Empat']);
        $this->assertSame(1, $durasi['Aula Contoh Jam Kosong']);
        $this->assertSame(1, $durasi['Aula Contoh Paket']);
        $this->assertSame(1, $durasi['Aula Contoh Tanpa Harga']);

        // Kosong pada satuan jam diberi peringatan, bukan digagalkan
        $this->assertSame(['Aula Contoh Jam Kosong'], array_column($laporan['peringatan'], 'nama'));

        // Di atas batas durasi estimasi BR-01 (30) ditolak
        $this->assertSame(6, $laporan['gagal'][0]['baris']);
        $this->assertContains('Durasi minimal harus antara 1 dan 30.', $laporan['gagal'][0]['pesan']);
    }

    public function test_baris_salah_dilaporkan_dengan_pesan_bahasa_indonesia(): void
    {
        $service = app(GedungImportService::class);
        $baris = array_filter(
            $service->bacaCsv(config('kurasi.csv')),
            fn ($b) => $b['sumber_id'] === 'osm:way/4'
        );

        $laporan = $service->import($baris, ['folder_foto' => config('kurasi.foto_dir')]);

        $this->assertSame(0, $laporan['dibuat']);
        $this->assertCount(1, $laporan['gagal']);
        $this->assertSame(5, $laporan['gagal'][0]['baris']);

        $pesan = implode(' | ', $laporan['gagal'][0]['pesan']);
        foreach ([
            'Kategori "Kategori Asal" tidak ditemukan.',
            'Kecamatan "Kecamatan Antah" tidak ditemukan.',
            'Jenis acara tidak ditemukan: Ulang Tahun.',
            'Harga mulai harus berupa angka bulat.',
            'Satuan harga harus salah satu dari: jam, sesi, hari, paket.',
            'Nomor WhatsApp tidak valid (format 62xxx).',
            'URL booking harus diawali http:// atau https://.',
            'Kapasitas minimal tidak boleh lebih besar dari kapasitas maksimal.',
            'Foto "bukan-gambar.jpg" harus berupa gambar JPG, PNG, atau WEBP.',
            'Foto "../kurasi.csv" tidak ditemukan.',
        ] as $harapan) {
            $this->assertStringContainsString($harapan, $pesan);
        }
        $this->assertSame(0, Gedung::count());
    }

    public function test_file_csv_tidak_ada_tidak_membuat_error(): void
    {
        config(['kurasi.csv' => base_path('tests/Fixtures/kurasi/tidak-ada.csv')]);

        $this->seed(KurasiGedungSeeder::class);

        $this->assertSame(0, Gedung::count());
    }

    public function test_gedung_kurasi_publish_langsung_tampil_di_katalog(): void
    {
        $this->seed(KurasiGedungSeeder::class);

        $this->getJson('/api/v1/gedung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Gedung Contoh Lengkap')
            ->assertJsonPath('data.0.jumlah_foto', 2);
    }
}
