<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\LayananTambahan;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** CRUD gedung admin (UC-08, FR-22 s.d. FR-26, BR-04, TC-55 s.d. TC-59). */
class GedungCrudTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/gedung';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
        Sanctum::actingAs(User::factory()->create());
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Gedung Contoh Melati',
            'kategori_id' => Kategori::value('id'),
            'kecamatan_id' => Kecamatan::where('nama', 'Coblong')->value('id'),
            'alamat' => 'Jl. Contoh No. 1, Bandung',
            'latitude' => -6.89,
            'longitude' => 107.61,
            'kapasitas_min' => 100,
            'kapasitas_max' => 500,
            'harga_mulai' => 15000000,
            'satuan_harga' => 'sesi',
            'durasi_sesi_jam' => 6,
            'durasi_minimal' => 1,
            'deskripsi' => 'Gedung fiktif untuk pengujian.',
            'kontak_nama' => 'Bu Contoh',
            'kontak_wa' => '0812-3456-7890',
            'kontak_telepon' => null,
            'url_booking' => null,
            'url_website' => 'https://melati.example.com',
            'instagram' => '@contohmelati',
            'sumber_data' => null,
            'sumber_id' => null,
            'terakhir_diverifikasi' => null,
            'status' => 'draft',
            'jenis_acara' => JenisAcara::limit(2)->pluck('id')->all(),
            'fasilitas' => Fasilitas::limit(3)->pluck('id')->all(),
        ], $ubah);
    }

    private function gedungSiapPublish(array $atribut = []): Gedung
    {
        $g = Gedung::factory()->create($atribut + ['status' => 'draft', 'kontak_wa' => '6281234567890']);
        GambarGedung::factory()->for($g)->cover()->create();
        $g->jenisAcara()->sync(JenisAcara::limit(1)->pluck('id'));

        return $g;
    }

    // ------------------------------------------------------------ Tambah

    public function test_tc55_tambah_gedung_valid(): void
    {
        $res = $this->postJson(self::URL, $this->dataValid())
            ->assertCreated()
            ->assertJsonPath('message', 'Gedung berhasil ditambahkan')
            ->assertJsonPath('data.slug', 'gedung-contoh-melati')
            ->assertJsonPath('data.status', 'draft');

        $g = Gedung::findOrFail($res->json('data.id'));
        $this->assertSame('contohmelati', $g->instagram);
        $this->assertCount(2, $g->jenisAcara);
        $this->assertCount(3, $g->fasilitas);
        $this->assertSame(15000000, $g->harga_mulai);
    }

    public function test_tc59_nomor_wa_disimpan_format_62(): void
    {
        $id = $this->postJson(self::URL, $this->dataValid(['kontak_wa' => '0812-3456-7890', 'kontak_telepon' => '(022) 4567890']))
            ->assertCreated()->json('data.id');

        $g = Gedung::find($id);
        $this->assertSame('6281234567890', $g->kontak_wa);
        $this->assertSame('62224567890', $g->kontak_telepon);
    }

    public function test_tc56_kapasitas_min_lebih_besar_ditolak(): void
    {
        $this->postJson(self::URL, $this->dataValid(['kapasitas_min' => 600, 'kapasitas_max' => 500]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.kapasitas_min.0', 'Kapasitas minimal tidak boleh lebih besar dari kapasitas maksimal.');
    }

    public function test_tc58_url_javascript_ditolak(): void
    {
        $this->postJson(self::URL, $this->dataValid([
            'url_website' => 'javascript:alert(1)',
            'url_booking' => 'ftp://contoh.example.com',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url_website', 'url_booking']);

        $this->assertSame(0, Gedung::count());
    }

    public function test_tc57_tambah_langsung_publish_tanpa_foto_ditolak(): void
    {
        $this->postJson(self::URL, $this->dataValid(['status' => 'publish']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', fn ($p) => str_contains($p, 'Belum ada foto'));
    }

    public function test_tc57_publish_tanpa_kanal_kontak_dan_jenis_acara_ditolak(): void
    {
        $g = $this->gedungSiapPublish();

        $res = $this->putJson(self::URL . '/' . $g->id, $this->dataValid([
            'status' => 'publish',
            'kontak_wa' => null,
            'url_website' => null,
            'jenis_acara' => [],
            'instagram' => 'contohmelati', // instagram tidak dihitung kanal utama
        ]))->assertUnprocessable();

        $pesan = $res->json('errors.status.0');
        $this->assertStringContainsString('jenis acara', $pesan);
        $this->assertStringContainsString('kanal kontak', $pesan);
        $this->assertStringNotContainsString('foto', $pesan);
        $this->assertSame('draft', $g->fresh()->status);
    }

    public function test_publish_setelah_syarat_lengkap_tampil_di_katalog(): void
    {
        $g = $this->gedungSiapPublish();

        $this->getJson('/api/v1/gedung')->assertJsonCount(0, 'data');

        $this->putJson(self::URL . '/' . $g->id, $this->dataValid(['status' => 'publish']))
            ->assertOk()
            ->assertJsonPath('data.status', 'publish');

        $this->getJson('/api/v1/gedung')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $g->id);
    }

    public function test_validasi_wajib_dan_pesan_bahasa_indonesia(): void
    {
        $this->postJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data tidak valid')
            ->assertJsonPath('errors.nama.0', 'Nama gedung wajib diisi.')
            ->assertJsonPath('errors.kapasitas_max.0', 'Kapasitas maksimal wajib diisi.')
            ->assertJsonPath('errors.kategori_id.0', 'Kategori wajib diisi.');
    }

    public function test_harga_tanpa_satuan_dan_sesi_tanpa_durasi_ditolak(): void
    {
        $this->postJson(self::URL, $this->dataValid(['satuan_harga' => null]))
            ->assertJsonPath('errors.satuan_harga.0', 'Satuan harga wajib dipilih jika harga diisi.');

        $this->postJson(self::URL, $this->dataValid(['satuan_harga' => 'sesi', 'durasi_sesi_jam' => null]))
            ->assertJsonPath('errors.durasi_sesi_jam.0', 'Durasi satu sesi wajib diisi untuk satuan sesi.');
    }

    public function test_by_request_mengosongkan_satuan_dan_paket_durasi_1(): void
    {
        $id = $this->postJson(self::URL, $this->dataValid(['harga_mulai' => null, 'satuan_harga' => 'jam', 'durasi_minimal' => 5]))
            ->assertCreated()->json('data.id');
        $g = Gedung::find($id);
        $this->assertNull($g->satuan_harga);
        $this->assertNull($g->durasi_sesi_jam);
        $this->assertSame(1, $g->durasi_minimal);

        $id = $this->postJson(self::URL, $this->dataValid(['nama' => 'Aula Contoh Paket', 'satuan_harga' => 'paket', 'durasi_minimal' => 4]))
            ->assertCreated()->json('data.id');
        $g = Gedung::find($id);
        $this->assertSame(1, $g->durasi_minimal);
        $this->assertNull($g->durasi_sesi_jam);
    }

    public function test_durasi_minimal_di_luar_rentang_ditolak(): void
    {
        $this->postJson(self::URL, $this->dataValid(['satuan_harga' => 'jam', 'durasi_minimal' => 31]))
            ->assertJsonValidationErrors('durasi_minimal');
    }

    public function test_master_tidak_ada_ditolak(): void
    {
        $res = $this->postJson(self::URL, $this->dataValid(['kategori_id' => 9999, 'jenis_acara' => [9999]]))
            ->assertJsonPath('errors.kategori_id.0', 'Kategori tidak ditemukan.');

        $this->assertSame('Jenis acara tidak ditemukan.', $res->json('errors')['jenis_acara.0'][0]);
    }

    public function test_sumber_id_unik(): void
    {
        Gedung::factory()->create(['sumber_id' => 'osm:way/1']);

        $this->postJson(self::URL, $this->dataValid(['sumber_id' => 'osm:way/1']))
            ->assertJsonPath('errors.sumber_id.0', 'ID sumber sudah dipakai gedung lain.');
    }

    public function test_slug_unik_untuk_nama_sama(): void
    {
        $this->postJson(self::URL, $this->dataValid())->assertCreated();
        $this->postJson(self::URL, $this->dataValid())->assertCreated()->assertJsonPath('data.slug', 'gedung-contoh-melati-2');
    }

    // ------------------------------------------------------------ Ubah

    public function test_ubah_gedung_dan_slug_ikut_nama(): void
    {
        $g = $this->gedungSiapPublish(['nama' => 'Gedung Contoh Lama']);

        $this->putJson(self::URL . '/' . $g->id, $this->dataValid(['nama' => 'Gedung Contoh Baru', 'fasilitas' => []]))
            ->assertOk()
            ->assertJsonPath('message', 'Perubahan gedung berhasil disimpan')
            ->assertJsonPath('data.slug', 'gedung-contoh-baru')
            ->assertJsonPath('data.fasilitas', []);

        $this->assertSame('gedung-contoh-baru', $g->fresh()->slug);
    }

    public function test_ubah_tanpa_ganti_nama_slug_tetap_dan_sumber_id_boleh_sama(): void
    {
        $g = $this->gedungSiapPublish(['nama' => 'Gedung Contoh Melati', 'sumber_id' => 'osm:way/7']);
        $slug = $g->slug;

        $this->putJson(self::URL . '/' . $g->id, $this->dataValid(['sumber_id' => 'osm:way/7']))->assertOk();

        $this->assertSame($slug, $g->fresh()->slug);
    }

    public function test_satuan_hari_ditolak_jika_ada_layanan_per_jam(): void
    {
        $g = $this->gedungSiapPublish(['satuan_harga' => 'jam']);
        LayananTambahan::factory()->for($g)->create(['satuan' => 'per_jam']);

        $this->putJson(self::URL . '/' . $g->id, $this->dataValid(['satuan_harga' => 'hari']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('satuan_harga');
    }

    public function test_show_untuk_form_edit(): void
    {
        $g = $this->gedungSiapPublish();

        $this->getJson(self::URL . '/' . $g->id)
            ->assertOk()
            ->assertJsonPath('data.id', $g->id)
            ->assertJsonStructure(['data' => ['gambar' => [['id', 'url', 'urutan', 'is_cover']], 'jenis_acara', 'fasilitas', 'kontak_wa']]);
    }

    // ------------------------------------------------------------ Hapus & verifikasi

    public function test_hapus_soft_delete_dan_hilang_dari_katalog(): void
    {
        $g = $this->gedungSiapPublish();
        $g->update(['status' => 'publish']);

        $this->deleteJson(self::URL . '/' . $g->id)->assertOk();

        $this->assertSoftDeleted('gedung', ['id' => $g->id]);
        $this->getJson('/api/v1/gedung')->assertJsonCount(0, 'data');
        $this->getJson(self::URL . '/' . $g->id)->assertNotFound();
    }

    public function test_tandai_terverifikasi_hari_ini(): void
    {
        $g = Gedung::factory()->create(['terakhir_diverifikasi' => '2026-01-01']);

        $this->patchJson(self::URL . '/' . $g->id . '/verifikasi')
            ->assertOk()
            ->assertJsonPath('data.terakhir_diverifikasi', now()->toDateString());

        $this->assertSame(now()->toDateString(), $g->fresh()->terakhir_diverifikasi->toDateString());
    }

    // ------------------------------------------------------------ Daftar

    public function test_daftar_termasuk_draft_dengan_alasan_dan_filter(): void
    {
        $draft = Gedung::factory()->create(['nama' => 'Aula Contoh Draft', 'status' => 'draft']);
        $publish = $this->gedungSiapPublish(['nama' => 'Gedung Contoh Publish']);
        $publish->update(['status' => 'publish']);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.jumlah_publish', 1)
            ->assertJsonPath('meta.jumlah_draft', 1);

        $this->getJson(self::URL . '?status=draft')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $draft->id)
            ->assertJsonPath('data.0.alasan_belum_publish', 'Belum ada foto, jenis acara');

        $this->getJson(self::URL . '?q=publish')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $publish->id);
        $this->getJson(self::URL . '?status=arsip')->assertUnprocessable();
    }

    public function test_daftar_tanpa_n_plus_1(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson(self::URL)->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        Gedung::factory()->count(3)->create();
        $sedikit = $hitung();
        Gedung::factory()->count(10)->create();

        $this->assertSame($sedikit, $hitung());
    }
}
