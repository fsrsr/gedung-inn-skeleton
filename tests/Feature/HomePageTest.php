<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Beranda (S5-3). Data dimuat home.js dari API, jadi yang diuji di sini kerangka dan aturannya. */
class HomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_beranda_punya_hero_pencarian_dan_bagian_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Cari Gedung Acara di Bandung | ', false)
            ->assertSee('action="' . url('/gedung') . '" method="GET" role="search"', false)
            ->assertSee('name="q"', false)
            ->assertSee('data-api="' . url('/api/v1/gedung') . '"', false)
            ->assertSee('id="tpl-card-gedung"', false)
            ->assertSee('Kategori populer')
            ->assertSee('Gedung terbaru')
            ->assertSee('js/kartu.js', false)
            ->assertSee('js/home.js', false)
            // Disclaimer & atribusi tetap ada di footer (FR-16)
            ->assertSee('OpenStreetMap contributors');
    }

    public function test_klaim_harga_transparan_dari_prototype_tidak_dipakai(): void
    {
        // docs/10-GAP-PROTOTYPE.md: "Harga transparan" bertentangan dengan disclaimer harga perkiraan.
        $this->get('/')->assertDontSee('Harga transparan')->assertSee('Estimasi biaya sebelum menghubungi');
    }

    public function test_home_js_aman_xss_dan_memakai_kartu_bersama(): void
    {
        $js = file_get_contents(public_path('js/home.js'));

        $this->assertStringContainsString('GiKartu.buat(tpl, g)', $js);
        $this->assertStringContainsString("sort: 'terbaru'", $js);
        $this->assertDoesNotMatchRegularExpression('/\.html\((g|k|res)\./', $js);
    }
}
