<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * S5-6: audit N+1 untuk endpoint daftar yang belum punya test jumlah query sendiri.
 * (Katalog, detail, bandingkan, admin gedung, statistik, dan dashboard sudah diuji di test masing-masing.)
 * Jumlah query harus sama untuk 3 gedung dan 15 gedung.
 */
class AuditQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
    }

    private function tambahGedung(int $jumlah): void
    {
        $jenis = JenisAcara::pluck('id');
        $fasilitas = Fasilitas::pluck('id');
        Gedung::factory()->publish()->count($jumlah)->create()->each(function (Gedung $g) use ($jenis, $fasilitas) {
            $g->jenisAcara()->attach($jenis->random(2));
            $g->fasilitas()->attach($fasilitas->random(3));
        });
    }

    private function hitungQuery(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function daftarUrl(): array
    {
        return [
            'master publik' => ['/api/v1/master', false],
            'admin kategori' => ['/api/v1/admin/kategori', true],
            'admin jenis acara' => ['/api/v1/admin/jenis-acara', true],
            'admin fasilitas' => ['/api/v1/admin/fasilitas', true],
        ];
    }

    #[DataProvider('daftarUrl')]
    public function test_jumlah_query_tidak_bertambah_mengikuti_jumlah_gedung(string $url, bool $admin): void
    {
        if ($admin) {
            Sanctum::actingAs(User::factory()->create());
        }

        $this->tambahGedung(3);
        $sedikit = $this->hitungQuery($url);

        $this->tambahGedung(12);
        $banyak = $this->hitungQuery($url);

        $this->assertSame($sedikit, $banyak, "Query {$url} bertambah: {$sedikit} -> {$banyak}");
    }
}
