<?php

namespace Tests\Feature\Api;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** GET /api/v1/gedung (FR-01 s.d. FR-05, TC-01 s.d. TC-08 level API). */
class GedungIndexTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/gedung';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
    }

    private function gedung(array $atribut = [], array $relasi = []): Gedung
    {
        $gedung = Gedung::factory()->publish()->create($atribut + [
            'kategori_id' => Kategori::where('slug', 'gedung-serbaguna')->value('id'),
            'kecamatan_id' => Kecamatan::where('nama', 'Andir')->value('id'),
        ]);

        if (isset($relasi['fasilitas'])) {
            $gedung->fasilitas()->sync(Fasilitas::whereIn('nama', $relasi['fasilitas'])->pluck('id'));
        }
        if (isset($relasi['jenis_acara'])) {
            $gedung->jenisAcara()->sync(JenisAcara::whereIn('slug', $relasi['jenis_acara'])->pluck('id'));
        }

        return $gedung;
    }

    private function idHasil(array $query = []): array
    {
        return collect($this->getJson(self::URL . '?' . http_build_query($query))->assertOk()->json('data'))
            ->pluck('id')->sort()->values()->all();
    }

    private function id(Gedung ...$gedung): array
    {
        return collect($gedung)->pluck('id')->sort()->values()->all();
    }

    // ------------------------------------------------------------ Daftar & format

    public function test_tc01_12_gedung_per_halaman_dengan_meta_pagination(): void
    {
        Gedung::factory()->count(15)->publish()->create();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data gedung berhasil dimuat')
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson(self::URL . '?page=2')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_tc02_gedung_draft_dan_terhapus_tidak_tampil(): void
    {
        $tampil = $this->gedung();
        Gedung::factory()->create(['status' => 'draft']);
        $this->gedung()->delete();

        $this->assertSame($this->id($tampil), $this->idHasil());
    }

    public function test_item_berisi_data_kartu_gedung(): void
    {
        $gedung = $this->gedung(['harga_mulai' => 750_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 3, 'kapasitas_max' => 500]);
        GambarGedung::factory()->create(['gedung_id' => $gedung->id, 'path' => 'gedung/a.jpg', 'is_cover' => true, 'urutan' => 0]);
        GambarGedung::factory()->create(['gedung_id' => $gedung->id, 'path' => 'gedung/b.jpg', 'is_cover' => false, 'urutan' => 1]);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.0.id', $gedung->id)
            ->assertJsonPath('data.0.slug', $gedung->slug)
            ->assertJsonPath('data.0.url', url('/gedung/' . $gedung->slug))
            ->assertJsonPath('data.0.kategori.nama', 'Gedung Serbaguna')
            ->assertJsonPath('data.0.kecamatan.nama', 'Andir')
            ->assertJsonPath('data.0.kapasitas_max', 500)
            ->assertJsonPath('data.0.harga_mulai', 750000)
            ->assertJsonPath('data.0.satuan_harga', 'jam')
            ->assertJsonPath('data.0.keterangan_sewa', 'Minimal 3 jam')
            ->assertJsonPath('data.0.jumlah_foto', 2)
            ->assertJsonPath('data.0.cover_url', url('/storage/gedung/a.jpg'))
            ->assertJsonMissingPath('data.0.kontak_wa');
    }

    public function test_per_page_bisa_diatur_maksimal_24(): void
    {
        Gedung::factory()->count(5)->publish()->create();

        $this->getJson(self::URL . '?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.last_page', 3);
        $this->getJson(self::URL . '?per_page=25')->assertStatus(422)->assertJsonValidationErrors('per_page');
    }

    // ------------------------------------------------------------ Filter

    public function test_tc03_cari_kata_kunci_di_nama_dan_alamat(): void
    {
        $diNama = $this->gedung(['nama' => 'Gedung Contoh Hall Melati', 'alamat' => 'Jl. A No. 1']);
        $diAlamat = $this->gedung(['nama' => 'Aula Contoh Kenanga', 'alamat' => 'Jl. Hallway No. 2']);
        $this->gedung(['nama' => 'Balai Contoh Mawar', 'alamat' => 'Jl. B No. 3']);

        $this->assertSame($this->id($diNama, $diAlamat), $this->idHasil(['q' => 'hall']));
    }

    public function test_karakter_wildcard_like_tidak_mencocokkan_semua(): void
    {
        $this->gedung(['nama' => 'Gedung Contoh Melati']);

        $this->assertSame([], $this->idHasil(['q' => '%']));
        $this->assertSame([], $this->idHasil(['q' => '_']));
    }

    public function test_tc04_filter_kapasitas_minimal(): void
    {
        $besar = $this->gedung(['kapasitas_max' => 500]);
        $pas = $this->gedung(['kapasitas_max' => 300]);
        $this->gedung(['kapasitas_max' => 299]);

        $hasil = $this->getJson(self::URL . '?kapasitas=300')->assertOk()->json('data');
        $this->assertSame($this->id($besar, $pas), collect($hasil)->pluck('id')->sort()->values()->all());
        $this->assertTrue(collect($hasil)->every(fn ($g) => $g['kapasitas_max'] >= 300));
    }

    public function test_tc05_filter_kombinasi_kecamatan_harga_fasilitas(): void
    {
        $coblong = Kecamatan::where('nama', 'Coblong')->value('id');

        $cocok = $this->gedung(['kecamatan_id' => $coblong, 'harga_mulai' => 15_000_000, 'satuan_harga' => 'paket'], ['fasilitas' => ['AC', 'Parkir Mobil']]);
        $this->gedung(['kecamatan_id' => $coblong, 'harga_mulai' => 16_000_000, 'satuan_harga' => 'paket'], ['fasilitas' => ['AC']]);
        $this->gedung(['kecamatan_id' => $coblong, 'harga_mulai' => 10_000_000, 'satuan_harga' => 'paket'], ['fasilitas' => ['Parkir Mobil']]);
        $this->gedung(['harga_mulai' => 10_000_000, 'satuan_harga' => 'paket'], ['fasilitas' => ['AC']]);

        $ac = Fasilitas::where('nama', 'AC')->value('id');

        $this->assertSame($this->id($cocok), $this->idHasil([
            'kecamatan' => $coblong, 'satuan' => 'paket', 'harga_max' => 15_000_000, 'fasilitas' => [$ac],
        ]));
    }

    public function test_fasilitas_lebih_dari_satu_bersifat_and(): void
    {
        $lengkap = $this->gedung([], ['fasilitas' => ['AC', 'Panggung', 'Toilet']]);
        $this->gedung([], ['fasilitas' => ['AC']]);
        $this->gedung([], ['fasilitas' => ['Panggung']]);

        $ids = Fasilitas::whereIn('nama', ['AC', 'Panggung'])->pluck('id')->all();

        $this->assertSame($this->id($lengkap), $this->idHasil(['fasilitas' => $ids]));
    }

    public function test_filter_kategori_dan_jenis_acara_memakai_slug(): void
    {
        $hall = $this->gedung(['kategori_id' => Kategori::where('slug', 'convention-hall')->value('id')], ['jenis_acara' => ['pernikahan', 'wisuda']]);
        $this->gedung(['kategori_id' => Kategori::where('slug', 'convention-hall')->value('id')], ['jenis_acara' => ['rapat']]);
        $this->gedung([], ['jenis_acara' => ['pernikahan']]);

        $this->assertSame($this->id($hall), $this->idHasil(['kategori' => 'convention-hall', 'jenis_acara' => 'pernikahan']));
    }

    public function test_harga_by_request_tampil_kecuali_filter_harga_diisi(): void
    {
        $murah = $this->gedung(['harga_mulai' => 2_000_000, 'satuan_harga' => 'hari']);
        $mahal = $this->gedung(['harga_mulai' => 9_000_000, 'satuan_harga' => 'hari']);
        $byRequest = Gedung::factory()->publish()->byRequest()->create();

        $this->assertSame($this->id($murah, $mahal, $byRequest), $this->idHasil());
        $this->assertSame($this->id($murah), $this->idHasil(['satuan' => 'hari', 'harga_max' => 5_000_000]));
        $this->assertSame($this->id($mahal), $this->idHasil(['satuan' => 'hari', 'harga_min' => 5_000_000]));
        $this->assertSame($this->id($murah, $mahal), $this->idHasil(['satuan' => 'hari', 'harga_min' => 0]));
    }

    public function test_filter_satuan_hanya_menampilkan_satuan_itu(): void
    {
        $jam = $this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 2]);
        $this->gedung(['harga_mulai' => 4_000_000, 'satuan_harga' => 'sesi', 'durasi_sesi_jam' => 6, 'durasi_minimal' => 1]);
        Gedung::factory()->publish()->byRequest()->create();

        $this->assertSame($this->id($jam), $this->idHasil(['satuan' => 'jam']));
    }

    public function test_harga_tanpa_satuan_ditolak_karena_satuan_berbeda_tidak_setara(): void
    {
        $this->getJson(self::URL . '?harga_max=5000000')
            ->assertStatus(422)
            ->assertJsonPath('errors.harga_max.0', 'Pilih satuan harga terlebih dahulu.');

        $this->getJson(self::URL . '?harga_min=1000&harga_max=5000000')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['harga_min', 'harga_max']);
    }

    public function test_sort_harga_tanpa_satuan_dikelompokkan_per_satuan(): void
    {
        $paketMurah = $this->gedung(['harga_mulai' => 20_000_000, 'satuan_harga' => 'paket', 'durasi_minimal' => 1]);
        $hari = $this->gedung(['harga_mulai' => 3_000_000, 'satuan_harga' => 'hari', 'durasi_minimal' => 1]);
        $jamMahal = $this->gedung(['harga_mulai' => 2_000_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 1]);
        $jamMurah = $this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 1]);
        $sesi = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'sesi', 'durasi_sesi_jam' => 4, 'durasi_minimal' => 1]);
        $byRequest = Gedung::factory()->publish()->byRequest()->create();

        $asc = collect($this->getJson(self::URL . '?sort=harga_asc')->json('data'))->pluck('id')->all();
        $desc = collect($this->getJson(self::URL . '?sort=harga_desc')->json('data'))->pluck('id')->all();

        $this->assertSame([$jamMurah->id, $jamMahal->id, $sesi->id, $hari->id, $paketMurah->id, $byRequest->id], $asc);
        $this->assertSame([$jamMahal->id, $jamMurah->id, $sesi->id, $hari->id, $paketMurah->id, $byRequest->id], $desc);
    }

    public function test_tc06_hasil_kosong(): void
    {
        $this->gedung(['kapasitas_max' => 500]);

        $this->getJson(self::URL . '?kapasitas=99999')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Gedung tidak ditemukan')
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    // ------------------------------------------------------------ Sort

    public function test_sort_harga_menaruh_by_request_paling_akhir(): void
    {
        $byRequest = Gedung::factory()->publish()->byRequest()->create();
        $sedang = $this->gedung(['harga_mulai' => 5_000_000, 'satuan_harga' => 'hari']);
        $murah = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari']);
        $mahal = $this->gedung(['harga_mulai' => 9_000_000, 'satuan_harga' => 'hari']);

        $asc = collect($this->getJson(self::URL . '?sort=harga_asc')->json('data'))->pluck('id')->all();
        $desc = collect($this->getJson(self::URL . '?sort=harga_desc')->json('data'))->pluck('id')->all();

        $this->assertSame([$murah->id, $sedang->id, $mahal->id, $byRequest->id], $asc);
        $this->assertSame([$mahal->id, $sedang->id, $murah->id, $byRequest->id], $desc);
    }

    public function test_sort_kapasitas_terbesar_dan_default_terbaru(): void
    {
        $lama = $this->gedung(['kapasitas_max' => 1000]);
        $lama->forceFill(['created_at' => now()->subDays(5)])->save();
        $baru = $this->gedung(['kapasitas_max' => 100]);
        $tengah = $this->gedung(['kapasitas_max' => 500]);
        $tengah->forceFill(['created_at' => now()->subDay()])->save();

        $this->assertSame([$lama->id, $tengah->id, $baru->id],
            collect($this->getJson(self::URL . '?sort=kapasitas_desc')->json('data'))->pluck('id')->all());
        $this->assertSame([$baru->id, $tengah->id, $lama->id],
            collect($this->getJson(self::URL)->json('data'))->pluck('id')->all());
    }

    // ------------------------------------------------------------ Validasi (TC-08)

    public function test_tc08_parameter_tidak_valid_mengembalikan_422_berformat_seragam(): void
    {
        $this->getJson(self::URL . '?harga_max=abc')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data tidak valid')
            ->assertJsonPath('errors.harga_max.0', 'Harga maksimal harus berupa angka bulat.');
    }

    public function test_parameter_tidak_valid_lainnya_ditolak(): void
    {
        $this->getJson(self::URL . '?sort=acak')->assertStatus(422)->assertJsonValidationErrors('sort');
        $this->getJson(self::URL . '?kategori=tidak-ada')->assertStatus(422)->assertJsonValidationErrors('kategori');
        $this->getJson(self::URL . '?kecamatan=99999')->assertStatus(422)->assertJsonValidationErrors('kecamatan');
        $this->getJson(self::URL . '?fasilitas[]=99999')->assertStatus(422)->assertJsonValidationErrors('fasilitas.0');
        $this->getJson(self::URL . '?kapasitas=0')->assertStatus(422)->assertJsonValidationErrors('kapasitas');
        $this->getJson(self::URL . '?satuan=minggu')->assertStatus(422)->assertJsonValidationErrors('satuan');
        $this->getJson(self::URL . '?satuan=jam&harga_min=5000&harga_max=1000')
            ->assertStatus(422)
            ->assertJsonPath('errors.harga_max.0', 'Harga maksimal tidak boleh lebih kecil dari harga minimal.');
    }

    // ------------------------------------------------------------ Performa (NFR-02)

    public function test_jumlah_query_tidak_bertambah_dengan_jumlah_gedung(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson(self::URL)->assertOk();
            $jumlah = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $jumlah;
        };

        foreach (Gedung::factory()->count(2)->publish()->create() as $g) {
            GambarGedung::factory()->create(['gedung_id' => $g->id, 'is_cover' => true]);
        }
        $sedikit = $hitung();

        foreach (Gedung::factory()->count(10)->publish()->create() as $g) {
            GambarGedung::factory()->create(['gedung_id' => $g->id, 'is_cover' => true]);
        }
        $banyak = $hitung();

        $this->assertSame($sedikit, $banyak);
    }
}
