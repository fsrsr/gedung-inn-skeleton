<?php

namespace App\Http\Requests;

use App\Services\BandingkanService;
use Illuminate\Foundation\Http\FormRequest;

/** GET /api/v1/bandingkan?ids=1,2,3 (FR-07, BR-05: maksimal 3 gedung). */
class BandingkanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ids = $this->query('ids');

        // "1,2,3" -> ["1","2","3"]. Array (ids[]=1) juga diterima.
        if (is_string($ids)) {
            $ids = $ids === '' ? [] : array_map('trim', explode(',', $ids));
        }

        $this->merge(['ids' => $ids]);
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:' . BandingkanService::MAKS],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu gedung untuk dibandingkan.',
            'ids.min' => 'Pilih minimal satu gedung untuk dibandingkan.',
            'ids.max' => 'Maksimal ' . BandingkanService::MAKS . ' gedung yang bisa dibandingkan.',
            'ids.*.integer' => 'ID gedung tidak valid.',
            'ids.*.min' => 'ID gedung tidak valid.',
            'ids.*.distinct' => 'Gedung yang sama tidak boleh dibandingkan dua kali.',
        ];
    }

    /** @return array<int, int> urutan sesuai permintaan */
    public function ids(): array
    {
        return array_map('intval', $this->validated('ids'));
    }
}
