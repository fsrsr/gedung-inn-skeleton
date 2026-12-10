<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Login admin (UC-07, FR-20, FR-21, TC-50 s.d. TC-54). */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->create(['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123']);
    }

    public function test_halaman_login_tanpa_akun_demo(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('name="_token"', false)
            ->assertDontSee('Akun demo')
            ->assertDontSee('admin@gedunginn.test')
            ->assertDontSee('admin123');
    }

    public function test_tc50_login_benar_masuk_admin(): void
    {
        $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->get('/admin/gedung')->assertOk()->assertSee('Kelola gedung');
    }

    public function test_tc51_login_salah_tetap_di_login_dengan_pesan(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_validasi_login_bahasa_indonesia(): void
    {
        $this->post('/login', ['email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Format email tidak valid.',
                'password' => 'Kata sandi wajib diisi.',
            ]);
    }

    public function test_tc52_gagal_5x_lalu_diblokir_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'salah'])->assertStatus(302);
        }

        // Percobaan ke-6, bahkan dengan kata sandi benar, ditolak sementara.
        $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123'])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan masuk');

        $this->assertGuest();
    }

    public function test_login_berhasil_mereset_hitungan_gagal(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123'])->assertRedirect('/admin');

        $this->assertSame(0, RateLimiter::attempts('login:admin@gedunginn.test|127.0.0.1'));
    }

    public function test_tc53_akses_admin_tanpa_login_ke_halaman_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/gedung')->assertRedirect('/login');
        $this->get('/admin/gedung/tambah')->assertRedirect('/login');
    }

    public function test_tc54_api_admin_tanpa_login_401_json(): void
    {
        $this->getJson('/api/v1/admin/gedung')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);

        $this->postJson('/api/v1/admin/gedung', [])->assertUnauthorized();
        $this->deleteJson('/api/v1/admin/gambar/1')->assertUnauthorized();
    }

    public function test_session_login_web_berlaku_di_api_admin_stateful(): void
    {
        $this->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123']);

        // Request AJAX dari halaman sendiri (Referer domain stateful) memakai session yang sama.
        $this->withHeaders(['Referer' => 'http://127.0.0.1:8000/admin/gedung'])
            ->getJson('/api/v1/admin/gedung')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_login_membuang_hash_password_user_sebelumnya_di_session(): void
    {
        // Sisa sesi admin lain (akun dihapus / password diganti tanpa logout). Jika tidak dibuang,
        // AuthenticateSession Sanctum me-logout admin baru di request API pertama (401).
        // Alur lengkapnya dicek manual dengan curl (docs/14-LAPORAN-SPRINT-3.md bagian 9).
        $this->withSession(['password_hash_web' => 'hash-milik-admin-lain', 'password_hash_sanctum' => 'x'])
            ->post('/login', ['email' => 'admin@gedunginn.test', 'password' => 'rahasia-uji-123'])
            ->assertRedirect('/admin')
            ->assertSessionMissing('password_hash_web')
            ->assertSessionMissing('password_hash_sanctum');
    }

    public function test_logout(): void
    {
        $this->actingAs($this->admin)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_admin_yang_sudah_login_tidak_melihat_form_login(): void
    {
        $this->actingAs($this->admin)->get('/login')->assertRedirect('/admin');
    }
}
