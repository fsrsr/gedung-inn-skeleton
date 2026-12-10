<?php

namespace App\Http\Requests;

use App\Services\EstimasiService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/estimasi (FR-09, BR-01). Validasi bentuk input di sini;
 * aturan yang bergantung pada gedung (durasi minimal, layanan milik gedung,
 * per_jam) ada di EstimasiService.
 */
class EstimasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Hanya gedung publish yang bisa diestimasi.
            'gedung_id' => ['required', 'integer', Rule::exists('gedung', 'id')->where('status', 'publish')->whereNull('deleted_at')],
            'durasi' => ['required', 'integer', 'min:1', 'max:' . EstimasiService::DURASI_MAKS],
            'jumlah_tamu' => ['required', 'integer', 'min:1', 'max:' . EstimasiService::TAMU_MAKS],
            'tanggal_rencana' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+3 years'],
            'layanan' => ['nullable', 'array', 'max:50'],
            'layanan.*.id' => ['required', 'integer', 'distinct'],
            'layanan.*.qty' => ['nullable', 'integer', 'min:1', 'max:' . EstimasiService::QTY_MAKS],
        ];
    }

    public function messages(): array
    {
        return [
            'gedung_id.exists' => 'Gedung tidak ditemukan.',
            'durasi.min' => 'Durasi minimal 1.',
            'durasi.max' => 'Durasi maksimal :max.',
            'jumlah_tamu.min' => 'Jumlah tamu minimal 1.',
            'jumlah_tamu.max' => 'Jumlah tamu maksimal 10.000.',
            'tanggal_rencana.after_or_equal' => 'Tanggal rencana tidak boleh sebelum hari ini.',
            'tanggal_rencana.before' => 'Tanggal rencana terlalu jauh.',
            'tanggal_rencana.date_format' => 'Tanggal rencana tidak valid.',
            'layanan.*.id.distinct' => 'Layanan tidak boleh dipilih dua kali.',
            'layanan.*.qty.min' => 'Jumlah unit minimal 1.',
            'layanan.*.qty.max' => 'Jumlah unit maksimal 1.000.',
        ];
    }

    public function attributes(): array
    {
        return [
            'gedung_id' => 'gedung',
            'durasi' => 'durasi',
            'jumlah_tamu' => 'jumlah tamu',
            'tanggal_rencana' => 'tanggal rencana',
            'layanan' => 'layanan',
            'layanan.*.id' => 'layanan',
            'layanan.*.qty' => 'jumlah unit',
        ];
    }
}
