<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengumumanRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan mengubah isi pengumuman.
     * Sesuai F21: Dinkes (serta Admin sebagai pengelola sistem).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['admin', 'dinkes']);
    }

    /**
     * Aturan validasi pembaruan pengumuman (U: Edit isi teks).
     * Mendukung pembaruan lengkap (judul + isi) maupun pembaruan isi teks saja.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'judul'         => ['sometimes', 'required', 'string', 'max:200'],
            'isi'           => ['required', 'string', 'max:10000'],
            'kategori_info' => ['nullable', 'string', 'in:krisis_stok,darurat,distribusi,umum'],
            'is_pinned'     => ['nullable', 'boolean'],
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
            'judul.required'   => 'Judul pengumuman tidak boleh kosong.',
            'judul.string'     => 'Judul pengumuman harus berupa teks.',
            'judul.max'        => 'Judul pengumuman maksimal 200 karakter.',
            'isi.required'     => 'Isi teks pengumuman wajib diisi.',
            'isi.string'       => 'Isi teks pengumuman harus berupa teks.',
            'isi.max'          => 'Isi teks pengumuman maksimal 10000 karakter.',
            'kategori_info.in' => 'Kategori informasi yang dipilih tidak valid.',
            'is_pinned.boolean' => 'Status sematkan harus berupa nilai boolean.',
        ];
    }
}
