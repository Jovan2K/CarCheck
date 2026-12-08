<?php

namespace App\Http\Requests;

class UpdateInspectionRequest extends StoreInspectionRequest
{
    // Inherits validation rules and messages from StoreInspectionRequest.

    /**
     * Cek kepemilikan sebelum validasi: hanya inspektur pembuat yang boleh merevisi inspeksi.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageInspection($this->route('inspection'));
    }

    /**
     * Revisi tidak memakai kode akses: mobil & penugasan sudah ditetapkan saat inspeksi dibuat.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return collect(parent::rules())->except('inspection_request_id')->all();
    }
}
