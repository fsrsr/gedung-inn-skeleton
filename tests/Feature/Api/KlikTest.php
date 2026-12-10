<?php

namespace Tests\Feature\Api;

use App\Models\Gedung;
use App\Models\KlikKontak;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** POST /api/v1/klik (FR-14, BR-03, TC-37 s.d. TC-41). */
class KlikTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/klik';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
    }

    private function gedung(array $atribut = []): Gedung
    {
        return Gedung::factory()->publish()->create($atribut + [
            'kontak_wa' => '6281234567890',
            'url_booking' => 'https://contoh.example.com/booking',
            'url_website' => null,
            'kontak_telepon' => null,
            'instagram' => null,
        ]);
    }

    public function test_tc37_klik_tercatat_dengan_kanal_dan_flag_estimasi(): void
    {
        $g = $this->gedung();

        // Bentuk sama seperti FormData dari sendBeacon (string "1"/"0").
        $this->post(self::URL, ['gedung_id' => (string) $g->id, 'kanal' => 'whatsapp', 'dengan_estimasi' => '1'])
            ->assertNoContent();
        $this->post(self::URL, ['gedung_id' => $g->id, 'kanal' => 'booking', 'dengan_estimasi' => '0'])
            ->assertNoContent();
        $this->postJson(self::URL, ['gedung_id' => $g->id, 'kanal' => 'booking'])->assertNoContent();

        $this->assertDatabaseHas('klik_kontak', ['gedung_id' => $g->id, 'kanal' => 'whatsapp', 'dengan_estimasi' => true]);
        $this->assertSame(2, KlikKontak::where('kanal', 'booking')->where('dengan_estimasi', false)->count());
        $this->assertNotNull(KlikKontak::first()->created_at);
    }

    public function test_tc40_kanal_tidak_dikenal_422_dan_tidak_tersimpan(): void
    {
        $g = $this->gedung();

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'kanal' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kanal.0', 'Kanal harus salah satu dari: booking, website, whatsapp, telepon, instagram.');

        $this->assertDatabaseCount('klik_kontak', 0);
    }

    public function test_kanal_yang_tidak_dimiliki_gedung_ditolak(): void
    {
        $g = $this->gedung(); // tidak punya website, telepon, instagram

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'kanal' => 'website'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kanal.0', 'Gedung ini tidak punya kanal tersebut.');

        $this->assertDatabaseCount('klik_kontak', 0);
    }

    public function test_gedung_draft_terhapus_atau_tidak_ada_ditolak(): void
    {
        $draft = Gedung::factory()->create(['status' => 'draft', 'kontak_wa' => '6281234567890']);
        $hapus = $this->gedung();
        $hapus->delete();

        foreach ([$draft->id, $hapus->id, 999999] as $id) {
            $this->postJson(self::URL, ['gedung_id' => $id, 'kanal' => 'whatsapp'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.gedung_id.0', 'Gedung tidak ditemukan.');
        }
        $this->postJson(self::URL, ['kanal' => 'whatsapp'])->assertJsonPath('errors.gedung_id.0', 'Gedung wajib diisi.');
        $this->postJson(self::URL, ['gedung_id' => $hapus->id, 'kanal' => 'whatsapp', 'dengan_estimasi' => 'ya'])
            ->assertJsonValidationErrors('dengan_estimasi');

        $this->assertDatabaseCount('klik_kontak', 0);
    }

    public function test_tc39_request_ke_31_dalam_semenit_ditolak_429(): void
    {
        $g = $this->gedung();

        for ($i = 0; $i < 30; $i++) {
            $this->postJson(self::URL, ['gedung_id' => $g->id, 'kanal' => 'whatsapp'])->assertNoContent();
        }

        $this->postJson(self::URL, ['gedung_id' => $g->id, 'kanal' => 'whatsapp'])
            ->assertStatus(429)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('klik_kontak', 30);
    }

    public function test_tc41_tabel_klik_tidak_punya_kolom_data_pengunjung(): void
    {
        $this->assertSame(
            ['created_at', 'dengan_estimasi', 'gedung_id', 'id', 'kanal'],
            collect(Schema::getColumnListing('klik_kontak'))->sort()->values()->all()
        );
    }

    // CSRF (token _token di FormData sendBeacon) tidak bisa diuji di PHPUnit karena Laravel mematikan
    // VerifyCsrfToken saat test. Dicek manual ke server (docs/15-LAPORAN-SPRINT-4.md).
}
