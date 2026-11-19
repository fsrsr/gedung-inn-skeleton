<?php

namespace Tests\Feature;

use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Tests\TestCase;

class SetupAplikasiTest extends TestCase
{
    public function test_halaman_beranda_memakai_layout_publik(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="csrf-token"', false)
            ->assertSee('js/app.js', false)
            ->assertSee('OpenStreetMap contributors')
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('Harga dan estimasi bersifat perkiraan');
    }

    public function test_layout_admin_punya_csrf_token_dan_helper_ajax(): void
    {
        $this->withoutVite();

        $html = view('layouts.admin')->render();

        $this->assertStringContainsString('<meta name="csrf-token"', $html);
        $this->assertStringContainsString('js/app.js', $html);
        $this->assertStringContainsString('noindex', $html);
    }

    public function test_helper_ajax_mengatur_csrf_dan_accept_json(): void
    {
        $js = file_get_contents(public_path('js/app.js'));

        $this->assertStringContainsString('$.ajaxSetup', $js);
        $this->assertStringContainsString("'X-CSRF-TOKEN'", $js);
        $this->assertStringContainsString("'Accept': 'application/json'", $js);
    }

    public function test_sanctum_stateful_aktif_di_grup_api(): void
    {
        $grup = $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['api'];

        $this->assertContains(EnsureFrontendRequestsAreStateful::class, $grup);
    }

    public function test_endpoint_sanctum_tanpa_login_mengembalikan_401_json(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_konfigurasi_lokal(): void
    {
        $this->assertSame('id', config('app.locale'));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('gedung_inn_test', config('database.connections.mysql.database'));
    }
}
