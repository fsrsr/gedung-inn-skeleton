<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** POST /api/v1/admin/import (FR-27, TC-68): hanya file CSV, maks 2 MB. */
class ImportRequest extends FormRequest
{
    public const MAKS_KB = 2048;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // extensions: nama file harus .csv; mimes: isi file harus teks (bukan gambar/biner yang diganti namanya).
            'file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:' . self::MAKS_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file CSV yang akan diimport.',
            'file.file' => 'File gagal diunggah. Coba lagi.',
            'file.uploaded' => 'File gagal diunggah. Coba lagi.',
            'file.extensions' => 'File harus berformat CSV (.csv).',
            'file.mimes' => 'File harus berformat CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}
