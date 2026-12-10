<?php

namespace Tests\Unit;

use App\Models\Gedung;
use App\Services\KanalKontakService;
use App\Services\WhatsappMessageService;
use PHPUnit\Framework\TestCase;

/** BR-02 prioritas kanal kontak (TC-30 s.d. TC-33). */
class KanalKontakServiceTest extends TestCase
{
    private KanalKontakService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new KanalKontakService(new WhatsappMessageService());
    }

    private function gedung(array $atribut): Gedung
    {
        return new Gedung($atribut + [
            'nama' => 'Gedung Contoh Melati',
            'url_booking' => null,
            'url_website' => null,
            'kontak_wa' => null,
            'kontak_telepon' => null,
            'instagram' => null,
        ]);
    }

    private function kanalSekunder(array $hasil): array
    {
        return array_column($hasil['sekunder'], 'kanal');
    }

    public function test_tc30_booking_jadi_utama_website_dan_wa_sekunder(): void
    {
        $hasil = $this->service->susun($this->gedung([
            'url_booking' => 'https://contoh.example.com/booking',
            'url_website' => 'https://contoh.example.com',
            'kontak_wa' => '6281234567890',
        ]));

        $this->assertSame('booking', $hasil['utama']['kanal']);
        $this->assertSame('Booking di situs resmi', $hasil['utama']['label']);
        $this->assertSame('https://contoh.example.com/booking', $hasil['utama']['url']);
        // WA tetap tampil walaupun ada booking (BR-02).
        $this->assertSame(['website', 'whatsapp'], $this->kanalSekunder($hasil));
    }

    public function test_tc31_tanpa_booking_website_jadi_utama(): void
    {
        $hasil = $this->service->susun($this->gedung([
            'url_website' => 'https://contoh.example.com',
            'kontak_wa' => '6281234567890',
        ]));

        $this->assertSame('website', $hasil['utama']['kanal']);
        $this->assertSame('Kunjungi situs resmi', $hasil['utama']['label']);
        $this->assertSame(['whatsapp'], $this->kanalSekunder($hasil));
    }

    public function test_tc32_hanya_wa_jadi_utama_dengan_pesan_terisi(): void
    {
        $hasil = $this->service->susun($this->gedung(['kontak_wa' => '6281234567890']));

        $this->assertSame('whatsapp', $hasil['utama']['kanal']);
        $this->assertSame('Hubungi via WhatsApp', $hasil['utama']['label']);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $hasil['utama']['url']);
        $this->assertSame([], $hasil['sekunder']);
    }

    public function test_tc33_hanya_telepon_jadi_utama_dengan_link_tel(): void
    {
        $hasil = $this->service->susun($this->gedung(['kontak_telepon' => '62224567890']));

        $this->assertSame('telepon', $hasil['utama']['kanal']);
        $this->assertSame('Telepon pengelola', $hasil['utama']['label']);
        $this->assertSame('tel:+62224567890', $hasil['utama']['url']);
    }

    public function test_instagram_selalu_sekunder_dan_paling_akhir(): void
    {
        $hasil = $this->service->susun($this->gedung([
            'kontak_wa' => '6281234567890',
            'kontak_telepon' => '62224567890',
            'instagram' => 'contohmelati',
        ]));

        $this->assertSame('whatsapp', $hasil['utama']['kanal']);
        $this->assertSame(['telepon', 'instagram'], $this->kanalSekunder($hasil));
        $this->assertSame('https://instagram.com/contohmelati', $hasil['sekunder'][1]['url']);
    }

    public function test_hanya_instagram_tidak_punya_tombol_utama(): void
    {
        $hasil = $this->service->susun($this->gedung(['instagram' => 'contohmelati']));

        $this->assertNull($hasil['utama']);
        $this->assertSame(['instagram'], $this->kanalSekunder($hasil));
    }

    public function test_tanpa_kanal_sama_sekali(): void
    {
        $this->assertSame(['utama' => null, 'sekunder' => []], $this->service->susun($this->gedung([])));
    }

    public function test_link_wa_pengganti_dipakai_untuk_estimasi(): void
    {
        $hasil = $this->service->susun(
            $this->gedung(['url_website' => 'https://contoh.example.com', 'kontak_wa' => '6281234567890']),
            'https://wa.me/6281234567890?text=estimasi'
        );

        $this->assertSame('https://wa.me/6281234567890?text=estimasi', $hasil['sekunder'][0]['url']);
    }

    public function test_semua_url_aman_untuk_href(): void
    {
        $hasil = $this->service->susun($this->gedung([
            'url_booking' => 'https://contoh.example.com/booking',
            'url_website' => 'http://contoh.example.com',
            'kontak_wa' => '6281234567890',
            'kontak_telepon' => '62224567890',
            'instagram' => 'contoh.melati',
        ]));

        foreach (array_merge([$hasil['utama']], $hasil['sekunder']) as $k) {
            $this->assertMatchesRegularExpression('#^(https?://|tel:\+\d+$)#', $k['url'], $k['kanal']);
        }
    }

    public function test_kanal_tersedia_untuk_validasi_klik(): void
    {
        $this->assertSame([], $this->service->tersedia($this->gedung([])));
        $this->assertSame(
            ['booking', 'whatsapp', 'instagram'],
            $this->service->tersedia($this->gedung([
                'url_booking' => 'https://contoh.example.com/booking',
                'kontak_wa' => '6281234567890',
                'instagram' => 'contohhall',
            ]))
        );
    }
}
