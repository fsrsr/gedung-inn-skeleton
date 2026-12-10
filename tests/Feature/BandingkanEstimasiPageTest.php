<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kerangka halaman Sprint 3 dan aturan frontend (S3-2, S3-3, S3-5, S3-7). */
class BandingkanEstimasiPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_bandingkan(): void
    {
        $this->get('/bandingkan')
            ->assertOk()
            ->assertSee('<title>Bandingkan Gedung | ', false)
            ->assertSee('data-halaman="bandingkan"', false)
            ->assertSee('data-api="' . url('/api/v1/bandingkan') . '"', false)
            ->assertSee('Belum ada gedung untuk dibandingkan')
            ->assertSee('js/bandingkan.js', false)
            ->assertSee('js/compare.js', false);
    }

    public function test_floating_bar_dan_tombol_bandingkan_di_halaman_publik(): void
    {
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
        $g = Gedung::factory()->publish()->create();

        $this->get('/gedung')
            ->assertSee('id="bar-bandingkan"', false)
            ->assertSee('id="jumlah-bandingkan"', false)
            ->assertSee('js-bandingkan', false);

        $this->get('/gedung/' . $g->slug)
            ->assertSee('id="btn-bandingkan-detail"', false)
            ->assertSee('id="tpl-estimasi"', false)
            ->assertSee('js/estimasi.js', false);
    }

    public function test_halaman_master_hanya_admin(): void
    {
        $this->get('/admin/master')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/master')
            ->assertOk()
            ->assertSee('Master data')
            ->assertSee('data-jenis="jenis-acara"', false);
    }

    public function test_js_tidak_menghitung_total_dan_aman_xss(): void
    {
        $estimasi = file_get_contents(public_path('js/estimasi.js'));
        $bandingkan = file_get_contents(public_path('js/bandingkan.js'));
        $compare = file_get_contents(public_path('js/compare.js'));

        // Total & sorotan dari server (CLAUDE.md: frontend tidak menghitung ulang total).
        $this->assertStringContainsString("url: '/api/v1/estimasi'", $estimasi);
        $this->assertStringContainsString('h.total', $estimasi);
        $this->assertStringNotContainsString('harga_mulai *', $estimasi);
        $this->assertStringContainsString('data.sorotan', $bandingkan);
        $this->assertStringContainsString('window.sudahEstimasi', $estimasi);

        foreach ([$estimasi, $bandingkan, $compare] as $js) {
            $this->assertDoesNotMatchRegularExpression('/\.html\((g|l|h|f|m)\./', $js);
        }
        // Maks 3 gedung (BR-05)
        $this->assertStringContainsString('var MAKS = 3;', $compare);
    }
}
