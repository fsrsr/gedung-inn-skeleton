<?php

namespace App\Http\Requests\Admin;

/**
 * PUT /api/v1/admin/gedung/{gedung}. Aturan sama dengan tambah; bedanya
 * sumber_id unik mengabaikan gedung ini dan cek foto (BR-04) memakai foto yang sudah ada.
 */
class UpdateGedungRequest extends StoreGedungRequest
{
}
