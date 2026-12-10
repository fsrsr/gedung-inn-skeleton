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

/** Dashboard admin (FR-33, FR-26, TC-70, S5-1, S5-2). */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/dashboard';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 10:00:00'));
    }

    private function klik(Gedung $g, string $waktu, int $jumlah = 1): void
    {
        KlikKontak::factory()->count($jumlah)->for($g)->kanal('whatsapp')->pada($waktu)->create();
    }

    public function test_tanpa_login_401_dan_halaman_ke_login(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_ringkasan_gedung_dan_klik(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $gedung = Gedung::factory()->publish()->count(7)->create(['terakhir_diverifikasi' => '2026-12-01']);
        Gedung::factory()->count(2)->create(['status' => 'draft', 'terakhir_diverifikasi' => '2026-12-01']);
        Gedung::factory()->publish()->create(['terakhir_diverifikasi' => '2026-12-01'])->delete(); // tidak dihitung

        // 7 hari terakhir = 14 s.d. 20 Des
        $this->klik($gedung[0], '2026-12-14 00:00:00', 2);
        $this->klik($gedung[1], '2026-12-20 09:00:00', 6);
        $this->klik($gedung[2], '2026-12-13 23:59:59', 3);   // 8 hari lalu: hanya masuk 30 hari
        $this->klik($gedung[3], '2026-11-21 08:00:00');      // hari pertama dari 30 hari
        foreach ([4, 5, 6] as $i) {
            $this->klik($gedung[$i], '2026-12-10 08:00:00');
        }
        $this->klik($gedung[0], '2026-11-20 08:00:00', 9);   // di luar 30 hari

        $d = $this->getJson(self::URL)->assertOk()->assertJsonPath('success', true)->json('data');

        $this->assertSame(7, $d['gedung_publish']);
        $this->assertSame(2, $d['gedung_draft']);
        $this->assertSame(8, $d['klik_7_hari']);
        $this->assertSame(15, $d['klik_30_hari']);
        $this->assertCount(30, $d['harian']);
        $this->assertSame('2026-11-21', $d['harian'][0]['tanggal']);
        $this->assertSame('2026-12-20', $d['harian'][29]['tanggal']);

        // Top 5 urut terbanyak
        $this->assertCount(5, $d['top_gedung']);
        $this->assertSame([$gedung[1]->id, $gedung[2]->id, $gedung[0]->id], array_slice(array_column($d['top_gedung'], 'gedung_id'), 0, 3));
        $this->assertSame([6, 3, 2, 1, 1], array_column($d['top_gedung'], 'total'));
    }

    public function test_daftar_belum_diverifikasi_lebih_dari_90_hari(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $belum = Gedung::factory()->publish()->create(['nama' => 'Gedung Contoh Belum', 'terakhir_diverifikasi' => null]);
        $lama = Gedung::factory()->create(['nama' => 'Gedung Contoh Lama', 'status' => 'draft', 'terakhir_diverifikasi' => '2026-09-20']); // 91 hari
        Gedung::factory()->publish()->create(['terakhir_diverifikasi' => '2026-09-21']);  // tepat 90 hari: belum perlu
        Gedung::factory()->publish()->create(['terakhir_diverifikasi' => '2026-12-19']);
        Gedung::factory()->publish()->create(['terakhir_diverifikasi' => null])->delete(); // terhapus: tidak tampil

        $v = $this->getJson(self::URL)->assertOk()->json('data.belum_diverifikasi');

        $this->assertSame(2, $v['total']);
        $this->assertSame(90, $v['batas_hari']);
        $this->assertSame([$belum->id, $lama->id], array_column($v['data'], 'id'));
        $this->assertNull($v['data'][0]['hari_sejak']);
        $this->assertEquals(['terakhir_diverifikasi' => '2026-09-20', 'hari_sejak' => 91, 'status' => 'draft'],
            array_intersect_key($v['data'][1], array_flip(['terakhir_diverifikasi', 'hari_sejak', 'status'])));
    }

    public function test_tc70_verifikasi_menghilangkan_gedung_dari_daftar(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $g = Gedung::factory()->publish()->create(['terakhir_diverifikasi' => '2026-01-01']);

        $this->getJson(self::URL)->assertJsonPath('data.belum_diverifikasi.total', 1);

        $this->patchJson("/api/v1/admin/gedung/{$g->id}/verifikasi")
            ->assertOk()
            ->assertJsonPath('data.terakhir_diverifikasi', '2026-12-20');

        $this->getJson(self::URL)
            ->assertJsonPath('data.belum_diverifikasi.total', 0)
            ->assertJsonPath('data.belum_diverifikasi.data', []);
    }

    public function test_daftar_verifikasi_dibatasi_10_dan_query_tetap(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $gedung = Gedung::factory()->publish()->count(14)->create(['terakhir_diverifikasi' => null]);
        foreach ($gedung as $g) {
            $this->klik($g, '2026-12-19 08:00:00');
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.belum_diverifikasi.total', 14)
            ->assertJsonCount(10, 'data.belum_diverifikasi.data');
        $query = collect(DB::getQueryLog())->pluck('query')
            ->filter(fn ($q) => str_contains($q, 'klik_kontak') || str_contains($q, '`gedung`'));

        // 5 query statistik + 1 jumlah status + 2 daftar verifikasi
        $this->assertCount(8, $query, $query->implode(' | '));
    }

    public function test_halaman_dashboard(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create())->get('/admin')
            ->assertOk()
            ->assertSee('<title>Dashboard | ', false)
            ->assertSee('data-api="' . url('/api/v1/admin/dashboard') . '"', false)
            ->assertSee('id="grafik-klik"', false)
            ->assertSee('js/admin/dashboard.js', false)
            ->assertSee('Perlu diverifikasi ulang');
    }
}
