<?php

namespace Tests\Feature\Api;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\LayananTambahan;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** GET /api/v1/gedung/{slug} (FR-06, FR-12, TC-10 s.d. TC-12, TC-30 level API). */
class GedungShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
    }

    private function gedungLengkap(array $atribut = []): Gedung
    {
        $gedung = Gedung::factory()->publish()->satuan('sesi')->create($atribut + [
            'nama' => 'Gedung Contoh Melati',
            'url_booking' => 'https://melati.example.com/booking',
            'url_website' => 'https://melati.example.com',
            'kontak_wa' => '6281234567890',
            'kontak_telepon' => null,
            'instagram' => 'contohmelati',
            'sumber_data' => 'https://www.openstreetmap.org/way/123',
            'terakhir_diverifikasi' => '2026-12-01',
        ]);

        GambarGedung::factory()->for($gedung)->create(['path' => 'gedung/b.jpg', 'urutan' => 1]);
        GambarGedung::factory()->for($gedung)->cover()->create(['path' => 'gedung/a.jpg']);
        $gedung->jenisAcara()->sync(JenisAcara::where('slug', 'pernikahan')->pluck('id'));
        $gedung->fasilitas()->sync([Fasilitas::where('nama', 'AC')->value('id') => ['keterangan' => 'Central']]);
        LayananTambahan::factory()->for($gedung)->create(['nama' => 'Kursi tambahan', 'harga' => 10000, 'satuan' => 'per_unit']);

        return $gedung;
    }

    public function test_tc10_detail_lengkap(): void
    {
        $g = $this->gedungLengkap();

        $res = $this->getJson('/api/v1/gedung/' . $g->slug)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $g->id)
            ->assertJsonPath('data.nama', 'Gedung Contoh Melati')
            ->assertJsonPath('data.satuan_harga', 'sesi')
            ->assertJsonPath('data.jenis_acara.0.slug', 'pernikahan')
            ->assertJsonPath('data.fasilitas.0.nama', 'AC')
            ->assertJsonPath('data.fasilitas.0.keterangan', 'Central')
            ->assertJsonPath('data.layanan_tambahan.0.satuan', 'per_unit')
            ->assertJsonPath('data.layanan_tambahan.0.harga', 10000)
            ->assertJsonPath('data.sumber_label', 'OpenStreetMap')
            ->assertJsonPath('data.terakhir_diverifikasi', '2026-12-01')
            ->assertJsonStructure(['data' => [
                'alamat', 'latitude', 'longitude', 'deskripsi', 'kapasitas_min', 'kapasitas_max', 'harga_mulai',
                'durasi_minimal', 'durasi_sesi_jam', 'keterangan_sewa', 'kategori' => ['nama', 'slug'], 'kecamatan' => ['id', 'nama'],
                'gambar' => [['id', 'url', 'caption', 'is_cover']], 'kontak' => ['utama', 'sekunder'], 'sumber_data',
            ]]);

        // Galeri urut sesuai `urutan`: cover (urutan 0) lebih dulu.
        $this->assertTrue($res->json('data.gambar.0.is_cover'));
        $this->assertStringEndsWith('gedung/a.jpg', $res->json('data.gambar.0.url'));
        // Kolom internal admin tidak ikut.
        $this->assertArrayNotHasKey('status', $res->json('data'));
        $this->assertArrayNotHasKey('sumber_id', $res->json('data'));
    }

    public function test_tc30_kontak_disusun_server_sesuai_prioritas(): void
    {
        $g = $this->gedungLengkap();

        $this->getJson('/api/v1/gedung/' . $g->slug)
            ->assertJsonPath('data.kontak.utama.kanal', 'booking')
            ->assertJsonPath('data.kontak.utama.label', 'Booking di situs resmi')
            ->assertJsonPath('data.kontak.sekunder.0.kanal', 'website')
            ->assertJsonPath('data.kontak.sekunder.1.kanal', 'whatsapp')
            ->assertJsonPath('data.kontak.sekunder.1.label', 'Tanya via WhatsApp')
            ->assertJsonPath('data.kontak.sekunder.2.kanal', 'instagram');
    }

    public function test_tc11_slug_tidak_ada_404_json(): void
    {
        $this->getJson('/api/v1/gedung/tidak-ada')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);
    }

    public function test_gedung_draft_dan_terhapus_tidak_bisa_dibuka(): void
    {
        $draft = Gedung::factory()->create(['status' => 'draft']);
        $terhapus = Gedung::factory()->publish()->create();
        $terhapus->delete();

        $this->getJson('/api/v1/gedung/' . $draft->slug)->assertNotFound();
        $this->getJson('/api/v1/gedung/' . $terhapus->slug)->assertNotFound();
    }

    public function test_tc12_gedung_by_request(): void
    {
        $g = Gedung::factory()->publish()->byRequest()->create();

        $this->getJson('/api/v1/gedung/' . $g->slug)
            ->assertOk()
            ->assertJsonPath('data.harga_mulai', null)
            ->assertJsonPath('data.satuan_harga', null)
            ->assertJsonPath('data.keterangan_sewa', null);
    }

    public function test_jumlah_query_tetap(): void
    {
        $g = $this->gedungLengkap();
        LayananTambahan::factory()->count(5)->for($g)->create();
        GambarGedung::factory()->count(5)->for($g)->create();

        DB::enableQueryLog();
        $this->getJson('/api/v1/gedung/' . $g->slug)->assertOk();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        // gedung + kategori + kecamatan + gambar + fasilitas + jenis acara + layanan
        $this->assertLessThanOrEqual(7, $jumlah);
    }
}
