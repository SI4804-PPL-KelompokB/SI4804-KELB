<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArsipLaporanRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan mengubah judul arsip laporan.
     * Sesuai F20 & PBI-19: hanya Dinkes (dan Admin).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['admin', 'dinkes']);
    }

    /**
     * Aturan validasi pembaruan judul arsip laporan (U: Edit judul arsip).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul'   => ['required', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Pesan kustom kesalahan validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul arsip laporan wajib diisi.',
            'judul.string'   => 'Judul arsip laporan harus berupa teks.',
            'judul.max'      => 'Judul arsip laporan maksimal 200 karakter.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max'    => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
