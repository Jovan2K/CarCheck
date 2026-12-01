<?php

namespace App\Http\Requests;

class UpdateCarRequest extends StoreCarRequest
{
    // Inherits validation rules and messages from StoreCarRequest.

    /**
     * Cek kepemilikan sebelum validasi: hanya pemilik mobil yang boleh mengubah datanya.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageCar($this->route('car'));
    }
}