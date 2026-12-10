<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\ImportRequest;
use App\Models\ImportLog;
use App\Services\GedungImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Import gedung dari CSV (UC-09, FR-27, FR-28). */
class ImportController extends ApiController
{
    public const MAKS_BARIS = 1000;

    public function __construct(private readonly GedungImportService $service)
    {
    }

    /** GET /api/v1/admin/import/template: header + 1 contoh baris (nama fiktif). */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8 dengan benar
            fputcsv($out, GedungImportService::KOLOM_TEMPLATE);
            fputcsv($out, GedungImportService::CONTOH_TEMPLATE);
            fclose($out);
        }, 'template-import-gedung.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** POST /api/v1/admin/import: validasi per baris, upsert sumber_id, laporan baris gagal. */
    public function store(ImportRequest $request): JsonResponse
    {
        $file = $request->file('file');

        try {
            $baris = $this->service->bacaCsv($file->getRealPath());
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['file' => 'File CSV kosong atau tidak bisa dibaca.']);
        }

        $header = array_keys(reset($baris) ?: []);
        if ($baris === []) {
            throw ValidationException::withMessages(['file' => 'File CSV tidak berisi baris data.']);
        }
        $kurang = array_diff(GedungImportService::KOLOM_WAJIB, $header);
        if ($kurang) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ada di header: ' . implode(', ', $kurang) . '. Gunakan template CSV.',
            ]);
        }
        if (count($baris) > self::MAKS_BARIS) {
            throw ValidationException::withMessages(['file' => 'Maksimal ' . self::MAKS_BARIS . ' baris per file.']);
        }

        // Foto ditambahkan manual lewat admin (docs/03-ERD.md bagian 4).
        $laporan = $this->service->import($baris, ['status_otomatis' => false, 'abaikan_foto' => true]);

        $errors = collect($laporan['gagal'])->map(fn (array $g) => [
            'baris' => $g['baris'],
            'nama' => $g['nama'],
            'pesan' => implode(' ', $g['pesan']),
        ])->values()->all();

        $hasil = [
            'total_baris' => count($baris),
            'dibuat' => $laporan['dibuat'],
            'diperbarui' => $laporan['diperbarui'],
            'gagal' => count($errors),
            'errors' => $errors,
            'peringatan' => $laporan['peringatan'],
        ];

        ImportLog::create([
            'user_id' => $request->user()->id,
            'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
            'total_baris' => $hasil['total_baris'],
            'dibuat' => $hasil['dibuat'],
            'diperbarui' => $hasil['diperbarui'],
            'gagal' => $hasil['gagal'],
            'error_detail' => $errors ?: null,
        ]);

        $pesan = "Import selesai: {$hasil['dibuat']} dibuat, {$hasil['diperbarui']} diperbarui, {$hasil['gagal']} gagal";

        return $this->sukses($hasil, $pesan);
    }
}
