<?php

namespace App\Http\Requests\Admin;

use App\Services\StatistikKlikService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * GET /api/v1/admin/statistik-klik?dari=&sampai=&gedung_id= (FR-29).
 * Tanpa tanggal: 30 hari terakhir sampai hari ini.
 */
class StatistikKlikRequest extends FormRequest
{
    public const RENTANG_MAKS_HARI = 366;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'gedung_id' => ['nullable', 'integer', 'exists:gedung,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            [$dari, $sampai] = $this->rentang();
            if ($sampai->lt($dari)) {
                $v->errors()->add('sampai', 'Tanggal akhir tidak boleh sebelum tanggal awal.');
            } elseif ($dari->diffInDays($sampai) + 1 > self::RENTANG_MAKS_HARI) {
                $v->errors()->add('dari', 'Rentang tanggal maksimal ' . self::RENTANG_MAKS_HARI . ' hari.');
            }
        });
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function rentang(): array
    {
        $sampai = $this->filled('sampai')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->input('sampai'))
            : CarbonImmutable::today();
        $dari = $this->filled('dari')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->input('dari'))
            : $sampai->subDays(StatistikKlikService::HARI_DEFAULT - 1);

        return [$dari, $sampai];
    }

    public function messages(): array
    {
        return [
            'dari.date_format' => 'Tanggal awal tidak valid.',
            'sampai.date_format' => 'Tanggal akhir tidak valid.',
            'gedung_id.integer' => 'Gedung tidak valid.',
            'gedung_id.exists' => 'Gedung tidak ditemukan.',
        ];
    }
}
