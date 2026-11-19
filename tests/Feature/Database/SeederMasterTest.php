<?php

namespace Tests\Feature\Database;

use App\Models\Fasilitas;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'admin.name' => 'Admin Uji',
            'admin.email' => 'admin@uji.test',
            'admin.password' => 'rahasia-khusus-test',
        ]);
    }

    public function test_database_seeder_mengisi_semua_data_master(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(30, Kecamatan::count());
        $this->assertSame(5, Kategori::count());
        $this->assertSame(7, JenisAcara::count());
        $this->assertSame(12, Fasilitas::count());

        $this->assertDatabaseHas('kecamatan', ['nama' => 'Coblong']);
        $this->assertDatabaseHas('kecamatan', ['nama' => 'Ujungberung']);
        $this->assertDatabaseHas('kategori', ['slug' => 'aula-kampus-instansi', 'nama' => 'Aula Kampus/Instansi']);
        $this->assertDatabaseHas('jenis_acara', ['slug' => 'seminar-konferensi', 'nama' => 'Seminar/Konferensi']);
        $this->assertDatabaseHas('fasilitas', ['nama' => 'Catering In-house']);
    }

    public function test_seeder_aman_dijalankan_ulang_tanpa_duplikat(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(30, Kecamatan::count());
        $this->assertSame(5, Kategori::count());
        $this->assertSame(1, User::count());
    }

    public function test_admin_dibuat_dari_env_dengan_password_ter_hash(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@uji.test')->firstOrFail();
        $this->assertSame('Admin Uji', $admin->name);
        $this->assertNotSame('rahasia-khusus-test', $admin->password);
        $this->assertTrue(Hash::check('rahasia-khusus-test', $admin->password));
    }

    public function test_admin_seeder_gagal_jelas_jika_password_kosong(): void
    {
        config(['admin.password' => '']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD di .env belum diisi');

        $this->seed(AdminSeeder::class);
    }

    public function test_admin_seeder_gagal_jelas_jika_email_kosong(): void
    {
        config(['admin.email' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_EMAIL di .env belum diisi');

        $this->seed(AdminSeeder::class);
    }
}
