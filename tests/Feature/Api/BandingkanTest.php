<?php

namespace Tests\Feature\Api;

use App\Models\Fasilitas;
use App\Models\Gedung;
use App\Models\LayananTambahan;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** GET /api/v1/bandingkan (FR-08, BR-05, TC-22). */
class BandingkanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
    }

    private function gedung(array $atribut, array $fasilitas = []): Gedung
    {
        $g = Gedung::factory()->publish()->create($atribut + ['url_booking' => null, 'url_website' => null, 'kontak_telepon' => null, 'instagram' => null, 'kontak_wa' => '6281234567890']);
        $g->fasilitas()->sync(Fasilitas::whereIn('nama', $fasilitas)->pluck('id'));

        return $g;
    }

    public function test_tc22_tabel_dan_sorotan(): void
    {
        $a = $this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 2, 'kapasitas_max' => 300], ['AC', 'Toilet']);
        $b = $this->gedung(['harga_mulai' => 450_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 2, 'kapasitas_max' => 200], ['AC', 'Toilet', 'Wi-Fi']);
        $c = $this->gedung(['harga_mulai' => null, 'satuan_harga' => null, 'kapasitas_max' => 900], ['AC']);
        LayananTambahan::factory()->for($a)->create(['nama' => 'Sound system', 'satuan' => 'per_acara']);

        $res = $this->getJson("/api/v1/bandingkan?ids={$b->id},{$a->id},{$c->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data.gedung')
            // Urutan mengikuti permintaan.
            ->assertJsonPath('data.gedung.0.id', $b->id)
            ->assertJsonPath('data.gedung.1.harga_minimal_sewa', 1_000_000)
            ->assertJsonPath('data.gedung.0.harga_minimal_sewa', 900_000)
            ->assertJsonPath('data.gedung.2.harga_minimal_sewa', null)
            ->assertJsonPath('data.gedung.1.layanan_tambahan.0.nama', 'Sound system')
            ->assertJsonPath('data.gedung.0.kontak.utama.kanal', 'whatsapp')
            ->assertJsonPath('data.gedung.0.kanal_tersedia', ['whatsapp'])
            ->assertJsonPath('data.sorotan.harga_minimal_sewa', [$b->id])
            ->assertJsonPath('data.sorotan.kapasitas', [$c->id])
            ->assertJsonPath('data.sorotan.fasilitas', [$b->id])
            ->assertJsonPath('data.tidak_tersedia', []);

        // Baris fasilitas = gabungan fasilitas ketiga gedung.
        $this->assertSame(['AC', 'Toilet', 'Wi-Fi'], array_column($res->json('data.fasilitas'), 'nama'));
    }

    public function test_gedung_tidak_publish_dikembalikan_di_tidak_tersedia(): void
    {
        $a = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari']);
        $draft = Gedung::factory()->create(['status' => 'draft']);
        $hapus = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari']);
        $hapus->delete();

        $this->getJson("/api/v1/bandingkan?ids={$a->id},{$draft->id},{$hapus->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.gedung')
            ->assertJsonPath('data.tidak_tersedia', [$draft->id, $hapus->id]);
    }

    public function test_validasi_maks_3_dan_format(): void
    {
        $this->getJson('/api/v1/bandingkan?ids=1,2,3,4')
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'Maksimal 3 gedung yang bisa dibandingkan.');

        $this->getJson('/api/v1/bandingkan')->assertJsonPath('errors.ids.0', 'Pilih minimal satu gedung untuk dibandingkan.');
        $this->getJson('/api/v1/bandingkan?ids=1,abc')->assertUnprocessable();
        $this->getJson('/api/v1/bandingkan?ids=1,1')->assertUnprocessable();
    }

    public function test_jumlah_query_tetap(): void
    {
        $ids = collect(range(1, 3))->map(fn () => $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari'], ['AC', 'Toilet'])->id);

        DB::enableQueryLog();
        $this->getJson('/api/v1/bandingkan?ids=' . $ids->implode(','))->assertOk();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        // gedung + kategori + kecamatan + cover + fasilitas + jenis acara + layanan (+ count gambar di query utama)
        $this->assertLessThanOrEqual(7, $jumlah);
    }
}
