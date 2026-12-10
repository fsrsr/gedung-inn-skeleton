<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** POST /api/v1/admin/gedung/{gedung}/gambar: upload banyak foto (FR-32, NFR-06). */
class StoreGambarRequest extends FormRequest
{
    public const MAKS_PER_UNGGAH = 10;
    public const MAKS_PER_GEDUNG = 20;
    public const MAKS_KB = 2048;
    public const TIPE_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'gambar' => ['required', 'array', 'min:1', 'max:' . self::MAKS_PER_UNGGAH],
            // mimes memeriksa ekstensi hasil tebakan isi file, mimetypes memeriksa tipe MIME isi file.
            'gambar.*' => [
                'required', 'file', 'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:' . self::MAKS_KB,
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            // NFR-06: periksa isi file sungguhan dengan finfo, bukan nama atau MIME kiriman browser.
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            foreach (array_values((array) $this->file('gambar', [])) as $i => $file) {
                $kunci = "gambar.{$i}";
                if (! $v->errors()->has($kunci) && $file instanceof \Illuminate\Http\UploadedFile
                    && ! in_array($finfo->file($file->getRealPath()), self::TIPE_MIME, true)) {
                    $v->errors()->add($kunci, 'File ke-' . ($i + 1) . ' harus JPG, PNG, atau WEBP.');
                }
            }

            $gedung = $this->route('gedung');
            $baru = count((array) $this->file('gambar', []));
            if ($gedung && $gedung->gambar()->count() + $baru > self::MAKS_PER_GEDUNG) {
                $v->errors()->add('gambar', 'Satu gedung maksimal ' . self::MAKS_PER_GEDUNG . ' foto.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'gambar.required' => 'Pilih minimal satu foto.',
            'gambar.max' => 'Maksimal ' . self::MAKS_PER_UNGGAH . ' foto sekali unggah.',
            'gambar.*.image' => 'File ke-:position bukan gambar.',
            'gambar.*.mimes' => 'File ke-:position harus JPG, PNG, atau WEBP.',
            'gambar.*.mimetypes' => 'File ke-:position harus JPG, PNG, atau WEBP.',
            'gambar.*.max' => 'File ke-:position lebih dari 2 MB.',
            'gambar.*.uploaded' => 'File ke-:position gagal diunggah (mungkin lebih dari 2 MB).',
        ];
    }

    public function attributes(): array
    {
        return ['gambar' => 'foto', 'gambar.*' => 'foto'];
    }
}
