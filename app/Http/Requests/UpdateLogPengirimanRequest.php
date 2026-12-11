<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLogPengirimanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sesuai F17: yang boleh diubah hanya jam pembaruan (dan keterangan).
     * Status tidak diubah; bila salah input, log dihapus lalu diinput ulang.
     */
    public function rules(): array
    {
        return [
            'waktu_update' => ['required', 'date', 'before_or_equal:now'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'waktu_update.required' => 'Jam pembaruan wajib diisi.',
            'waktu_update.before_or_equal' => 'Waktu pembaruan tidak boleh di masa depan.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ];
    }
}
