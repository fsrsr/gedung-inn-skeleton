<?php

namespace App\Services;

use App\Models\Gedung;

/**
 * Prioritas kanal kontak (BR-02, FR-12). Satu-satunya tempat urutan kanal ditentukan.
 *
 * Urutan tombol utama: booking > website > WhatsApp > telepon.
 * - Kanal lain yang tersedia menjadi tombol sekunder, dengan urutan yang sama.
 * - WhatsApp tetap tampil sebagai sekunder walaupun ada link booking.
 * - Instagram selalu sekunder dan selalu paling akhir.
 */
class KanalKontakService
{
    public const KANAL = ['booking', 'website', 'whatsapp', 'telepon', 'instagram'];

    public const LABEL = [
        'booking' => 'Booking di situs resmi',
        'website' => 'Kunjungi situs resmi',
        'whatsapp' => 'Hubungi via WhatsApp',
        'telepon' => 'Telepon pengelola',
        'instagram' => 'Instagram',
    ];

    /** Label saat kanal tampil sebagai tombol sekunder (lebih pendek). */
    public const LABEL_SEKUNDER = [
        'booking' => 'Booking online',
        'website' => 'Situs resmi',
        'whatsapp' => 'Tanya via WhatsApp',
        'telepon' => 'Telepon',
        'instagram' => 'Instagram',
    ];

    public function __construct(private readonly WhatsappMessageService $wa)
    {
    }

    /**
     * Kanal yang terisi di gedung, tanpa urutan prioritas. Dipakai validasi POST /klik:
     * klik pada kanal yang tidak dimiliki gedung tidak dicatat.
     *
     * @return array<int, string>
     */
    public function tersedia(Gedung $gedung): array
    {
        return array_keys(array_filter([
            'booking' => filled($gedung->url_booking),
            'website' => filled($gedung->url_website),
            'whatsapp' => filled($gedung->kontak_wa),
            'telepon' => filled($gedung->kontak_telepon),
            'instagram' => filled($gedung->instagram),
        ]));
    }

    /**
     * @param  string|null  $waUrl  link WA pengganti (mis. berisi estimasi, Sprint 3)
     * @return array{utama: ?array{kanal:string,label:string,url:string}, sekunder: array<int, array{kanal:string,label:string,url:string}>}
     */
    public function susun(Gedung $gedung, ?string $waUrl = null): array
    {
        // Urutan array = urutan prioritas.
        $kanal = array_filter([
            'booking' => $gedung->url_booking ?: null,
            'website' => $gedung->url_website ?: null,
            'whatsapp' => filled($gedung->kontak_wa) ? ($waUrl ?? $this->wa->link($gedung)) : null,
            'telepon' => filled($gedung->kontak_telepon) ? 'tel:+' . $gedung->kontak_telepon : null,
        ]);

        $utama = array_key_first($kanal);
        $sekunder = array_diff_key($kanal, $utama ? [$utama => true] : []);

        if (filled($gedung->instagram)) {
            $sekunder['instagram'] = 'https://instagram.com/' . rawurlencode($gedung->instagram);
        }

        return [
            'utama' => $utama ? ['kanal' => $utama, 'label' => self::LABEL[$utama], 'url' => $kanal[$utama]] : null,
            'sekunder' => collect($sekunder)
                ->map(fn (string $url, string $k) => ['kanal' => $k, 'label' => self::LABEL_SEKUNDER[$k], 'url' => $url])
                ->values()
                ->all(),
        ];
    }
}
