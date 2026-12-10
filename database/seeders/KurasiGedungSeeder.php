<?php

namespace Database\Seeders;

use App\Services\GedungImportService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeder SEMENTARA data gedung asli hasil kurasi tim (S1-5), sebelum fitur import
 * CSV di admin selesai (S4-5). Tidak dipanggil oleh DatabaseSeeder.
 *
 *   php artisan db:seed --class=KurasiGedungSeeder
 *
 * - Membaca config('kurasi.csv'), default scripts/data-collector/kandidat_kurasi.csv.
 * - Hanya baris dengan status_kurasi "lengkap" atau "tanpa_harga".
 * - Aman dijalankan ulang: upsert berdasarkan sumber_id (lihat GedungImportService).
 * - Foto opsional: kolom `foto` berisi nama file di config('kurasi.foto_dir'),
 *   dipisah titik koma (contoh: "aula-a-1.jpg;aula-a-2.jpg"), kolom `sumber_foto` untuk caption.
 * - Gedung yang belum memenuhi BR-04 (foto, jenis acara, kanal kontak) masuk sebagai draft.
 */
class KurasiGedungSeeder extends Seeder
{
    public function run(GedungImportService $import): void
    {
        $path = config('kurasi.csv');
        $statusDiambil = config('kurasi.status_diambil');

        try {
            $semua = $import->bacaCsv($path);
        } catch (RuntimeException $e) {
            $this->command?->error($e->getMessage());

            return;
        }

        $baris = array_filter($semua, fn ($b) => in_array(strtolower(trim((string) ($b['status_kurasi'] ?? ''))), $statusDiambil, true));

        if (! $baris) {
            $this->command?->warn('Belum ada baris dengan status_kurasi ' . implode('/', $statusDiambil) . " di {$path}.");

            return;
        }

        $laporan = $import->import($baris, [
            'folder_foto' => config('kurasi.foto_dir'),
            // Baris berstatus lengkap dianggap baru diverifikasi kalau kolom tanggal tidak ada.
            'verifikasi_default' => now()->toDateString(),
        ]);

        $this->command?->info(sprintf(
            'Kurasi: %d baris diproses, %d dibuat, %d diperbarui, %d publish, %d draft, %d gagal.',
            count($baris), $laporan['dibuat'], $laporan['diperbarui'], $laporan['publish'],
            count($laporan['draft']), count($laporan['gagal'])
        ));

        foreach ($laporan['draft'] as $d) {
            $this->command?->line("  [draft] baris {$d['baris']} {$d['nama']}: {$d['alasan']}");
        }
        foreach ($laporan['peringatan'] as $p) {
            $this->command?->warn("  [cek] baris {$p['baris']} {$p['nama']}: {$p['pesan']}");
        }
        foreach ($laporan['gagal'] as $g) {
            $this->command?->error("  [gagal] baris {$g['baris']} " . ($g['nama'] ?? '(tanpa nama)') . ': ' . implode(' ', $g['pesan']));
        }
    }
}
