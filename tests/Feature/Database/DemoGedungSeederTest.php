<?php

namespace Tests\Feature\Database;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use Database\Factories\GedungFactory;
use Database\Seeders\DemoGedungSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoGedungSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_membuat_20_gedung_fiktif_bertanda_demo(): void
    {
        $this->seed(DemoGedungSeeder::class);

        $this->assertSame(DemoGedungSeeder::JUMLAH, Gedung::count());
        $this->assertSame(DemoGedungSeeder::JUMLAH, Gedung::where('sumber_id', 'like', 'demo:%')->count());
        $this->assertSame(0, Gedung::where('nama', 'not like', '% Contoh %')->count());
        $this->assertGreaterThan(0, Gedung::where('status', 'draft')->count());
        $this->assertGreaterThan(0, Gedung::whereNull('harga_mulai')->count());
    }

    public function test_gedung_publish_demo_memenuhi_br04(): void
    {
        $this->seed(DemoGedungSeeder::class);

        $gedung = Gedung::publish()->withCount(['gambar', 'jenisAcara'])->with('cover')->get();

        foreach ($gedung as $g) {
            $this->assertGreaterThanOrEqual(1, $g->gambar_count, "{$g->nama} tanpa foto");
            $this->assertNotNull($g->cover, "{$g->nama} tanpa cover");
            $this->assertGreaterThanOrEqual(1, $g->jenis_acara_count, "{$g->nama} tanpa jenis acara");
            $this->assertTrue(
                filled($g->url_booking) || filled($g->url_website) || filled($g->kontak_wa) || filled($g->kontak_telepon),
                "{$g->nama} tanpa kanal kontak"
            );
            Storage::disk('public')->assertExists($g->cover->path);
        }
    }

    public function test_layanan_per_jam_hanya_untuk_satuan_jam_atau_sesi(): void
    {
        // BR-01
        $this->seed(DemoGedungSeeder::class);

        $salah = LayananTambahan::where('satuan', 'per_jam')
            ->whereHas('gedung', fn ($q) => $q->whereNotIn('satuan_harga', ['jam', 'sesi'])->orWhereNull('satuan_harga'))
            ->count();

        $this->assertSame(0, $salah);
    }

    public function test_jalankan_ulang_tidak_menduplikasi_dan_hasilnya_sama(): void
    {
        $this->seed(DemoGedungSeeder::class);
        $namaPertama = Gedung::orderBy('sumber_id')->pluck('nama')->all();

        $this->seed(DemoGedungSeeder::class);
        $namaKedua = Gedung::orderBy('sumber_id')->pluck('nama')->all();

        $this->assertSame(DemoGedungSeeder::JUMLAH, Gedung::withTrashed()->count());
        $this->assertSame($namaPertama, $namaKedua);
    }

    public function test_kontak_demo_memakai_nomor_dan_domain_fiktif(): void
    {
        $this->seed(DemoGedungSeeder::class);

        foreach (Gedung::all() as $g) {
            $this->assertStringStartsWith('62800', $g->kontak_wa);
            foreach (['url_booking', 'url_website'] as $kolom) {
                if ($g->{$kolom}) {
                    $this->assertMatchesRegularExpression('#^https://[a-z0-9-]+\.example\.com(/|$)#', $g->{$kolom});
                }
            }
        }
    }

    public function test_koordinat_gedung_demo_sesuai_dengan_kecamatannya(): void
    {
        $this->seed(DemoGedungSeeder::class);

        $gedung = Gedung::with('kecamatan')->get();

        foreach ($gedung as $g) {
            $namaKecamatan = $g->kecamatan->nama;
            $this->assertArrayHasKey($namaKecamatan, GedungFactory::KOORDINAT_KECAMATAN);

            [$pusatLat, $pusatLng] = GedungFactory::KOORDINAT_KECAMATAN[$namaKecamatan];

            $this->assertEqualsWithDelta($pusatLat, (float) $g->latitude, 0.0041, "{$g->nama} ({$namaKecamatan}) latitude melenceng");
            $this->assertEqualsWithDelta($pusatLng, (float) $g->longitude, 0.0041, "{$g->nama} ({$namaKecamatan}) longitude melenceng");
            $this->assertStringContainsString("Kec. {$namaKecamatan}", $g->alamat);
        }
    }
}
