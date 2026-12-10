<?php

namespace Tests\Feature\Admin;

use App\Models\Gedung;
use App\Models\KlikKontak;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** GET /api/v1/admin/statistik-klik (FR-29, UC-10, TC-69). */
class StatistikKlikTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/statistik-klik';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 10:00:00'));
    }

    private function klik(Gedung $g, string $kanal, string $waktu, bool $estimasi = false, int $jumlah = 1): void
    {
        KlikKontak::factory()->count($jumlah)->for($g)->kanal($kanal)->denganEstimasi($estimasi)->pada($waktu)->create();
    }

    public function test_tanpa_login_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_tc69_rentang_7_hari_sesuai_isi_tabel(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = Gedung::factory()->publish()->create(['nama' => 'Gedung Contoh Melati']);
        $b = Gedung::factory()->publish()->create(['nama' => 'Aula Contoh Harmoni']);

        // Dalam rentang 14 s.d. 20 Des (batas awal dan akhir ikut dihitung)
        $this->klik($a, 'whatsapp', '2026-12-14 00:00:00', true, 3);
        $this->klik($a, 'booking', '2026-12-20 23:59:59');
        $this->klik($b, 'whatsapp', '2026-12-16 12:00:00', false, 5);
        $this->klik($b, 'telepon', '2026-12-18 08:00:00', true);
        // Di luar rentang
        $this->klik($a, 'whatsapp', '2026-12-13 23:59:59', false, 4);
        $this->klik($b, 'instagram', '2026-12-21 00:00:00');

        $d = $this->getJson(self::URL . '?dari=2026-12-14&sampai=2026-12-20')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->json('data');

        $this->assertSame(['dari' => '2026-12-14', 'sampai' => '2026-12-20'], $d['periode']);
        $this->assertSame(10, $d['total']);
        $this->assertSame(['booking' => 1, 'website' => 0, 'whatsapp' => 8, 'telepon' => 1, 'instagram' => 0], $d['per_kanal']);
        $this->assertSame(40.0, (float) $d['persen_dengan_estimasi']);

        // Urut terbanyak: B (6) lalu A (4)
        $this->assertSame([$b->id, $a->id], array_column($d['per_gedung'], 'gedung_id'));
        $this->assertEquals(['total' => 6, 'whatsapp' => 5, 'telepon' => 1, 'booking' => 0, 'dengan_estimasi' => 1],
            array_intersect_key($d['per_gedung'][0], array_flip(['total', 'whatsapp', 'telepon', 'booking', 'dengan_estimasi'])));
        $this->assertSame('Gedung Contoh Melati', $d['per_gedung'][1]['nama']);
        $this->assertSame(3, $d['per_gedung'][1]['dengan_estimasi']);

        // Harian: 7 hari lengkap, hari tanpa klik bernilai 0
        $this->assertCount(7, $d['harian']);
        $this->assertSame(['tanggal' => '2026-12-14', 'total' => 3], $d['harian'][0]);
        $this->assertSame(['tanggal' => '2026-12-15', 'total' => 0], $d['harian'][1]);
        $this->assertSame(10, array_sum(array_column($d['harian'], 'total')));
    }

    public function test_filter_gedung_dan_default_30_hari(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = Gedung::factory()->publish()->create();
        $b = Gedung::factory()->publish()->create();
        $this->klik($a, 'whatsapp', '2026-11-21 09:00:00', false, 2); // hari pertama dari 30 hari
        $this->klik($a, 'whatsapp', '2026-11-20 09:00:00');           // 31 hari lalu, di luar default
        $this->klik($b, 'website', '2026-12-19 09:00:00');

        $semua = $this->getJson(self::URL)->assertOk()->json('data');
        $this->assertSame(['dari' => '2026-11-21', 'sampai' => '2026-12-20'], $semua['periode']);
        $this->assertSame(3, $semua['total']);
        $this->assertCount(30, $semua['harian']);
        $this->assertNull($semua['gedung']);

        $satu = $this->getJson(self::URL . "?gedung_id={$b->id}")->assertOk()->json('data');
        $this->assertSame(1, $satu['total']);
        $this->assertSame(['id' => $b->id, 'nama' => $b->nama], $satu['gedung']);
        $this->assertCount(1, $satu['per_gedung']);
    }

    public function test_klik_gedung_terhapus_tetap_dihitung_dan_kosong_bernilai_nol(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $g = Gedung::factory()->publish()->create();
        $this->klik($g, 'booking', '2026-12-19 09:00:00');
        $g->delete();

        $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.per_gedung.0.status', 'dihapus');

        $kosong = $this->getJson(self::URL . '?dari=2026-01-01&sampai=2026-01-31')->assertOk()->json('data');
        $this->assertSame(0, $kosong['total']);
        $this->assertSame(0, $kosong['persen_dengan_estimasi']);
        $this->assertSame([], $kosong['per_gedung']);
    }

    public function test_validasi_tanggal(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson(self::URL . '?dari=2026-12-20&sampai=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonPath('errors.sampai.0', 'Tanggal akhir tidak boleh sebelum tanggal awal.');
        $this->getJson(self::URL . '?dari=20-12-2026')
            ->assertJsonPath('errors.dari.0', 'Tanggal awal tidak valid.');
        $this->getJson(self::URL . '?dari=2025-01-01&sampai=2026-12-20')
            ->assertJsonPath('errors.dari.0', 'Rentang tanggal maksimal 366 hari.');
        $this->getJson(self::URL . '?gedung_id=999999')
            ->assertJsonPath('errors.gedung_id.0', 'Gedung tidak ditemukan.');
    }

    public function test_jumlah_query_tetap_walau_gedung_banyak(): void
    {
        Sanctum::actingAs(User::factory()->create());
        foreach (Gedung::factory()->publish()->count(12)->create() as $g) {
            $this->klik($g, 'whatsapp', '2026-12-19 09:00:00');
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(self::URL)->assertOk()->assertJsonCount(12, 'data.per_gedung');
        $query = collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'klik_kontak') || str_contains($q, '`gedung`'));

        $this->assertCount(5, $query, 'Statistik tidak boleh N+1: ' . $query->implode(' | '));
    }
}
