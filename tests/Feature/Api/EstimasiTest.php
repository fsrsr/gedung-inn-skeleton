<?php

namespace Tests\Feature\Api;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** POST /api/v1/estimasi (FR-09 s.d. FR-11, FR-13, TC-17 s.d. TC-21, TC-35). */
class EstimasiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/estimasi';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
    }

    private function gedungSesi(): Gedung
    {
        return Gedung::factory()->publish()->create([
            'nama' => 'Gedung Contoh Melati',
            'harga_mulai' => 15_000_000,
            'satuan_harga' => 'sesi',
            'durasi_sesi_jam' => 6,
            'durasi_minimal' => 1,
            'kapasitas_max' => 500,
            'kontak_wa' => '6281234567890',
        ]);
    }

    public function test_tc17_dan_tc35_estimasi_dan_link_wa_berisi_total_yang_sama(): void
    {
        $g = $this->gedungSesi();
        $sound = LayananTambahan::factory()->for($g)->create(['nama' => 'Sound system', 'harga' => 2_500_000, 'satuan' => 'per_acara']);
        $kursi = LayananTambahan::factory()->for($g)->create(['nama' => 'Kursi tambahan', 'harga' => 10_000, 'satuan' => 'per_unit']);

        $res = $this->postJson(self::URL, [
            'gedung_id' => $g->id,
            'durasi' => 2,
            'jumlah_tamu' => 300,
            'tanggal_rencana' => now()->addMonths(3)->toDateString(),
            'layanan' => [['id' => $sound->id], ['id' => $kursi->id, 'qty' => 20]],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.biaya_sewa', 30_000_000)
            ->assertJsonPath('data.total', 32_700_000)
            ->assertJsonPath('data.rincian_layanan.1.subtotal', 200_000)
            ->assertJsonPath('data.peringatan', [])
            ->assertJsonPath('data.catatan', 'Perkiraan, harga akhir mengikuti pengelola');

        $url = $res->json('data.whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $pesan = rawurldecode(explode('?text=', $url)[1]);
        $this->assertStringContainsString('Gedung Contoh Melati', $pesan);
        $this->assertStringContainsString('300 tamu, 2 sesi', $pesan);
        $this->assertStringContainsString('Kursi tambahan (20)', $pesan);
        $this->assertStringContainsString('Rp32.700.000', $pesan);
    }

    public function test_tc18_layanan_per_orang(): void
    {
        $g = $this->gedungSesi();
        $catering = LayananTambahan::factory()->for($g)->create(['harga' => 50_000, 'satuan' => 'per_orang']);

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 300, 'layanan' => [['id' => $catering->id]]])
            ->assertOk()
            ->assertJsonPath('data.rincian_layanan.0.subtotal', 15_000_000);
    }

    public function test_tc19_tamu_melebihi_kapasitas_ada_peringatan(): void
    {
        $g = $this->gedungSesi();

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 600])
            ->assertOk()
            ->assertJsonCount(1, 'data.peringatan');
    }

    public function test_tc20_durasi_0_atau_negatif_ditolak(): void
    {
        $g = $this->gedungSesi();

        foreach ([0, -1] as $durasi) {
            $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => $durasi, 'jumlah_tamu' => 100])
                ->assertUnprocessable()
                ->assertJsonPath('errors.durasi.0', 'Durasi minimal 1.');
        }
    }

    public function test_tc21_durasi_di_bawah_minimal_sewa_422(): void
    {
        $g = Gedung::factory()->publish()->create(['harga_mulai' => 500_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 4]);

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 3, 'jumlah_tamu' => 50])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data tidak valid')
            ->assertJsonPath('errors.durasi.0', 'Minimal sewa 4 jam.');
    }

    public function test_gedung_by_request_draft_dan_layanan_gedung_lain_ditolak(): void
    {
        $byRequest = Gedung::factory()->publish()->byRequest()->create();
        $this->postJson(self::URL, ['gedung_id' => $byRequest->id, 'durasi' => 1, 'jumlah_tamu' => 50])
            ->assertUnprocessable()
            ->assertJsonPath('errors.gedung_id.0', 'Harga gedung ini by request. Hubungi pengelola untuk harga.');

        $draft = Gedung::factory()->create(['status' => 'draft']);
        $this->postJson(self::URL, ['gedung_id' => $draft->id, 'durasi' => 1, 'jumlah_tamu' => 50])
            ->assertJsonPath('errors.gedung_id.0', 'Gedung tidak ditemukan.');

        $g = $this->gedungSesi();
        $lain = LayananTambahan::factory()->create(['satuan' => 'per_acara']);
        $res = $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 50, 'layanan' => [['id' => $lain->id]]])
            ->assertUnprocessable();
        $this->assertSame('Layanan tidak tersedia di gedung ini.', $res->json('errors')['layanan.0.id'][0]);
    }

    public function test_tanggal_lampau_ditolak_dan_tanpa_wa_url_null(): void
    {
        $g = Gedung::factory()->publish()->create(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari', 'durasi_minimal' => 1, 'kontak_wa' => null]);

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 10, 'tanggal_rencana' => now()->subDay()->toDateString()])
            ->assertJsonPath('errors.tanggal_rencana.0', 'Tanggal rencana tidak boleh sebelum hari ini.');

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 10])
            ->assertOk()
            ->assertJsonPath('data.whatsapp_url', null);
    }

    public function test_throttle_30_per_menit(): void
    {
        $g = Gedung::factory()->publish()->create(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari', 'durasi_minimal' => 1]);

        for ($i = 0; $i < 30; $i++) {
            $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 10])->assertOk();
        }

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'durasi' => 1, 'jumlah_tamu' => 10])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    // TC-71 (tanpa token CSRF = 419) tidak bisa diuji di PHPUnit karena Laravel mematikan
    // VerifyCsrfToken saat test. Dicek manual ke server (lihat docs/14-LAPORAN-SPRINT-3.md).
}
