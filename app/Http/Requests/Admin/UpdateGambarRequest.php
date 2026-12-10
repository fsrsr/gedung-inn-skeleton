<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** PATCH /api/v1/admin/gambar/{gambar}: ubah urutan dan/atau jadikan cover (FR-32). */
class UpdateGambarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Posisi baru, mulai dari 0 (paling depan).
            'urutan' => ['required_without:is_cover', 'integer', 'min:0', 'max:100'],
            // Hanya bisa "jadikan cover". Melepas cover dilakukan dengan memilih foto lain.
            // "accepted" selalu dijalankan Laravel walau field kosong, jadi perlu "sometimes".
            // Kalau keduanya kosong, aturan required_without di "urutan" yang menolak.
            'is_cover' => ['sometimes', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'urutan.required_without' => 'Isi urutan baru atau pilih jadikan cover.',
            'is_cover.required_without' => 'Isi urutan baru atau pilih jadikan cover.',
            'is_cover.accepted' => 'Cover hanya bisa dipindahkan dengan memilih foto lain sebagai cover.',
        ];
    }

    public function attributes(): array
    {
        return ['urutan' => 'urutan', 'is_cover' => 'cover'];
    }
}
