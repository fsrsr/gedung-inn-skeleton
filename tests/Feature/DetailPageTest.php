<?php

namespace Tests\Feature;

use App\Models\Gedung;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman /gedung/{slug} (S2-2, TC-10, TC-11). */
class DetailPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
    }

    public function test_halaman_detail_memuat_kerangka_ajax(): void
    {
        $g = Gedung::factory()->publish()->create(['nama' => 'Aula Contoh Harmoni']);

        $this->get('/gedung/' . $g->slug)
            ->assertOk()
            ->assertSee('<title>Aula Contoh Harmoni | ', false)
            ->assertSee('data-api="' . url('/api/v1/gedung/' . $g->slug) . '"', false)
            ->assertSee('id="kontak-utama"', false)
            ->assertSee('id="slot-estimasi"', false)
            ->assertSee('js/detail.js', false)
            ->assertSee('OpenStreetMap contributors');
    }

    public function test_nama_gedung_di_escape(): void
    {
        $g = Gedung::factory()->publish()->create(['nama' => 'Gedung <script>alert(1)</script>']);

        $this->get('/gedung/' . $g->slug)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_tc11_slug_tidak_ada_halaman_404_rapi(): void
    {
        $this->get('/gedung/tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Lihat katalog gedung');
    }

    public function test_gedung_draft_404(): void
    {
        $g = Gedung::factory()->create(['status' => 'draft']);

        $this->get('/gedung/' . $g->slug)->assertNotFound();
    }

    public function test_detail_js_aman_xss_dan_link_eksternal_tab_baru(): void
    {
        $js = file_get_contents(public_path('js/detail.js'));

        $this->assertStringNotContainsString('.html(g.', $js);
        $this->assertStringNotContainsString('.html(f.', $js);
        $this->assertStringContainsString("rel: 'noopener noreferrer'", $js);
        $this->assertStringContainsString("target: '_blank'", $js);
        // Prioritas kanal tidak dihitung ulang di frontend (BR-02 hanya di KanalKontakService).
        $this->assertStringContainsString('kontak.utama', $js);
        $this->assertStringNotContainsString('url_booking', $js);
    }
}
