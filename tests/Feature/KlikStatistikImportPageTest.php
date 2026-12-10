<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\KlikKontak;
use App\Models\User;
use Database\Seeders\DemoKlikSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kerangka halaman dan data demo Sprint 4 (S4-2, S4-4, S4-5, S4-6). */
class KlikStatistikImportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
    }

    public function test_halaman_statistik_dan_import_hanya_admin(): void
    {
        $this->get('/admin/statistik')->assertRedirect('/login');
        $this->get('/admin/import')->assertRedirect('/login');

        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/admin/statistik')
            ->assertOk()
            ->assertSee('<title>Statistik kontak | ', false)
            ->assertSee('data-api="' . url('/api/v1/admin/statistik-klik') . '"', false)
            ->assertSee('js/admin/statistik.js', false)
            ->assertSee('aria-current="page"', false);

        $this->actingAs($admin)->get('/admin/import')
            ->assertOk()
            ->assertSee('Impor CSV')
            ->assertSee(url('/api/v1/admin/import/template'), false)
            ->assertSee('js/admin/import.js', false);

        // Menu admin memuat kedua halaman.
        $this->actingAs($admin)->get('/admin/gedung')
            ->assertSee(url('/admin/import'), false)
            ->assertSee(url('/admin/statistik'), false);
    }

    public function test_kontak_js_dimuat_di_halaman_publik(): void
    {
        $g = Gedung::factory()->publish()->create();

        $this->get('/gedung/' . $g->slug)->assertOk()->assertSee('js/kontak.js', false);
        $this->get('/bandingkan')->assertOk()->assertSee('js/kontak.js', false);
    }

    public function test_kontak_js_tidak_menghambat_pengalihan(): void
    {
        $js = file_get_contents(public_path('js/kontak.js'));

        $this->assertStringContainsString("navigator.sendBeacon", $js);
        $this->assertStringContainsString("fd.append('_token'", $js);
        $this->assertStringContainsString("window.sudahEstimasi ? 1 : 0", $js);
        $this->assertStringNotContainsString('.preventDefault(', $js);

        // Semua tombol kontak membawa data-gedung dan data-kanal.
        foreach (['detail.js', 'bandingkan.js'] as $f) {
            $isi = file_get_contents(public_path("js/{$f}"));
            $this->assertStringContainsString('btn-kontak', $isi);
            $this->assertStringContainsString("'data-kanal'", $isi);
            $this->assertStringContainsString("'data-gedung'", $isi);
        }
    }

    public function test_demo_klik_seeder_hanya_ke_kanal_yang_dimiliki_dan_tidak_menumpuk(): void
    {
        $wa = Gedung::factory()->publish()->create(['kontak_wa' => '6281234567890', 'url_booking' => null, 'url_website' => null, 'kontak_telepon' => null, 'instagram' => null]);
        $draft = Gedung::factory()->create(['status' => 'draft']);

        $this->seed(DemoKlikSeeder::class);

        $this->assertSame(DemoKlikSeeder::JUMLAH, KlikKontak::count());
        $this->assertSame(['whatsapp'], KlikKontak::distinct()->pluck('kanal')->all());
        $this->assertSame(0, KlikKontak::where('gedung_id', $draft->id)->count());
        $this->assertTrue(KlikKontak::where('created_at', '<', now()->subDays(30)->startOfDay())->doesntExist());

        // Dijalankan ulang tidak menambah data.
        $this->seed(DemoKlikSeeder::class);
        $this->assertSame(DemoKlikSeeder::JUMLAH, KlikKontak::count());
        $this->assertTrue($wa->is(KlikKontak::first()->gedung));
    }
}
