<?php

namespace Tests\Unit;

use App\Models\Gedung;
use App\Services\WhatsappMessageService;
use PHPUnit\Framework\TestCase;

/** FR-13 pesan WhatsApp tanpa estimasi (TC-34). Pesan dengan estimasi menyusul di S3-4. */
class WhatsappMessageServiceTest extends TestCase
{
    public function test_tc34_pesan_tanpa_estimasi_berisi_nama_gedung_dan_gedung_inn(): void
    {
        $service = new WhatsappMessageService();
        $gedung = new Gedung(['nama' => 'Aula Contoh Harmoni', 'kontak_wa' => '6281234567890']);

        $url = $service->link($gedung);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);

        $pesan = rawurldecode(substr($url, strlen('https://wa.me/6281234567890?text=')));
        $this->assertStringContainsString('Aula Contoh Harmoni', $pesan);
        $this->assertStringContainsString('Gedung Inn', $pesan);
        $this->assertStringNotContainsString('Estimasi', $pesan);
    }

    public function test_karakter_khusus_di_nama_di_encode(): void
    {
        $service = new WhatsappMessageService();
        $gedung = new Gedung(['nama' => 'Gedung A&B #1', 'kontak_wa' => '6281234567890']);

        $url = $service->link($gedung);

        $this->assertStringNotContainsString('&B', $url);
        $this->assertStringNotContainsString('#1', $url);
        $this->assertStringContainsString('A%26B%20%231', $url);
    }

    public function test_tanpa_nomor_wa_null(): void
    {
        $this->assertNull((new WhatsappMessageService())->link(new Gedung(['nama' => 'Gedung Contoh'])));
    }
}
