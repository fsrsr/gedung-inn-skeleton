<?php

namespace App\Services;

use App\Models\Gedung;

/**
 * Isi pesan dan link wa.me (FR-13). Satu-satunya tempat pesan WA disusun.
 *
 * Sprint 2: pesan tanpa estimasi (TC-34).
 * Sprint 3 (S3-4): tambahkan pesan berisi estimasi di kelas ini juga.
 */
class WhatsappMessageService
{
    /** Pesan awal sebelum estimasi dihitung: nama gedung + sumber "Gedung Inn". */
    public function pesanAwal(Gedung $gedung): string
    {
        return "Halo, saya menemukan {$gedung->nama} di Gedung Inn.\n"
            . 'Saya ingin bertanya tentang ketersediaan tanggal dan harga sewanya.';
    }

    /** Link wa.me dengan pesan terisi. Null kalau gedung tidak punya nomor WA. */
    public function link(Gedung $gedung, ?string $pesan = null): ?string
    {
        if (blank($gedung->kontak_wa)) {
            return null;
        }

        $pesan ??= $this->pesanAwal($gedung);

        return 'https://wa.me/' . $gedung->kontak_wa . '?text=' . rawurlencode($pesan);
    }
}
