<?php

namespace Tests\Feature;

use Tests\TestCase;

class KatalogPageTest extends TestCase
{
    public function test_halaman_katalog_memuat_kerangka_ajax(): void
    {
        $this->withoutVite();

        $this->get('/gedung')
            ->assertOk()
            ->assertSee('<title>Katalog Gedung | ', false)
            ->assertSee('id="form-filter"', false)
            ->assertSee('id="tpl-card-gedung"', false)
            ->assertSee('data-api="' . url('/api/v1/gedung') . '"', false)
            ->assertSee('data-master="' . url('/api/v1/master') . '"', false)
            ->assertSee('js/katalog.js', false)
            ->assertSee('Gedung tidak ditemukan')
            ->assertSee('Reset filter')
            ->assertSee('OpenStreetMap contributors')
            ->assertSee('aria-current="page"', false);
    }

    public function test_katalog_js_mengisi_teks_tanpa_html_mentah(): void
    {
        $js = file_get_contents(public_path('js/katalog.js'));
        $kartu = file_get_contents(public_path('js/kartu.js'));

        // Nama gedung dll. diisi dengan .text() (aman XSS), bukan .html(). Kartu dibuat di kartu.js (dipakai juga home).
        $this->assertStringContainsString("isi('link-nama').text(g.nama)", $kartu);
        $this->assertStringContainsString('GiKartu.buat(tplKartu, g)', $js);
        foreach ([$js, $kartu] as $isi) {
            $this->assertStringNotContainsString('.html(g.', $isi);
        }
        $this->assertStringContainsString('history.pushState', $js);
        $this->assertStringContainsString('popstate', $js);
    }
}
