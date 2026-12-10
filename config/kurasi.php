<?php

/*
| Sumber data gedung hasil kurasi tim (docs/09-PENGUMPULAN-DATA.md).
| Dipakai oleh: php artisan db:seed --class=KurasiGedungSeeder
| File CSV dan foto TIDAK di-commit (lihat .gitignore).
| Path relatif dihitung dari root proyek.
*/

$path = function (string $nilai): string {
    return preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $nilai) ? $nilai : base_path($nilai);
};

return [
    // CSV kurasi (format docs/03-ERD.md bagian 4 + kolom kurasi)
    'csv' => $path(env('KURASI_CSV') ?: 'scripts/data-collector/kandidat_kurasi.csv'),

    // Folder foto. Kolom `foto` di CSV berisi nama file relatif terhadap folder ini, dipisah titik koma.
    'foto_dir' => $path(env('KURASI_FOTO_DIR') ?: 'scripts/data-collector/foto'),

    // Hanya baris dengan status_kurasi ini yang dimasukkan ke database.
    'status_diambil' => ['lengkap', 'tanpa_harga'],
];
