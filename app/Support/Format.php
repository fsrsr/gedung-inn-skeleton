<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Format tampilan yang dipakai di PHP (pesan WA, dsb). Di JS padanannya GiApp.rupiah(). */
final class Format
{
    /** 32700000 -> "Rp32.700.000" (sama dengan GiApp.rupiah di public/js/app.js). */
    public static function rupiah(int $angka): string
    {
        return 'Rp' . number_format($angka, 0, ',', '.');
    }

    /** "2027-03-14" -> "14 Mar 2027" (nama bulan Bahasa Indonesia). */
    public static function tanggalPendek(string|CarbonInterface $tanggal): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat('j M Y');
    }
}
