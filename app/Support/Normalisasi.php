<?php

namespace App\Support;

/**
 * Normalisasi input gedung yang dipakai bersama oleh import CSV dan form admin,
 * supaya data dari dua jalur itu tersimpan dengan format yang sama (BR-04).
 */
final class Normalisasi
{
    /**
     * Nomor WA / telepon ke format 62xxx tanpa "+" (BR-04).
     * "0812-3456-7890" / "+62 812 3456 7890" / "812..." -> "6281234567890".
     * Nilai kosong menjadi null. Hasil tetap divalidasi regex oleh pemanggil.
     */
    public static function nomor(?string $nilai): ?string
    {
        if ($nilai === null || trim($nilai) === '') {
            return null;
        }

        $angka = preg_replace('/\D/', '', $nilai);

        return match (true) {
            $angka === '' => trim($nilai), // biarkan supaya gagal validasi, bukan hilang diam-diam
            str_starts_with($angka, '0') => '62' . substr($angka, 1),
            str_starts_with($angka, '8') => '62' . $angka,
            default => $angka,
        };
    }

    /** "@contohhall", "https://instagram.com/contohhall/" -> "contohhall". */
    public static function instagram(?string $nilai): ?string
    {
        if ($nilai === null || trim($nilai) === '') {
            return null;
        }

        $username = trim(preg_replace('#^(https?://)?(www\.)?instagram\.com/#i', '', trim($nilai)), "@/ \t");

        return $username === '' ? null : $username;
    }

    /**
     * Angka rupiah / bilangan bulat: "Rp 15.000.000" -> "15000000".
     * Teks lain dibiarkan supaya gagal validasi.
     */
    public static function angka(mixed $nilai): mixed
    {
        if (! is_string($nilai)) {
            return $nilai;
        }

        $nilai = trim($nilai);
        if ($nilai === '') {
            return null;
        }

        if (preg_match('/^(rp\.?)?[\s\d.,]+$/i', $nilai) && ! preg_match('/,\d{1,2}$/', $nilai)) {
            return preg_replace('/\D/', '', $nilai);
        }

        return $nilai;
    }
}
