<?php

namespace App\Http\Requests;

use App\Models\Gedung;
use App\Models\KlikKontak;
use App\Services\KanalKontakService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /api/v1/klik (FR-14, BR-03). Dikirim lewat navigator.sendBeacon sebagai FormData.
 * Hanya gedung publish, dan kanal harus benar-benar dimiliki gedung itu,
 * supaya statistik tidak berisi klik palsu.
 */
class StoreKlikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gedung_id' => ['required', 'integer', Rule::exists('gedung', 'id')->where('status', 'publish')->whereNull('deleted_at')],
            'kanal' => ['required', 'string', Rule::in(KlikKontak::KANAL)],
            'dengan_estimasi' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $gedung = Gedung::find($this->integer('gedung_id'));
            if ($gedung && ! in_array($this->input('kanal'), app(KanalKontakService::class)->tersedia($gedung), true)) {
                $v->errors()->add('kanal', 'Gedung ini tidak punya kanal tersebut.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'gedung_id.required' => 'Gedung wajib diisi.',
            'gedung_id.integer' => 'Gedung tidak valid.',
            'gedung_id.exists' => 'Gedung tidak ditemukan.',
            'kanal.required' => 'Kanal wajib diisi.',
            'kanal.in' => 'Kanal harus salah satu dari: booking, website, whatsapp, telepon, instagram.',
            'dengan_estimasi.boolean' => 'Nilai dengan_estimasi harus 0 atau 1.',
        ];
    }
}
