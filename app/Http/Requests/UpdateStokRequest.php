<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStokRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan memperbarui data stok obat internal.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['faskes', 'penyedia']) && $user->faskes_id !== null;
    }

    /**
     * Aturan validasi pembaruan sisa jumlah, tanggal kedaluwarsa, atau nomor batch.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $stokId = $this->route('id');
        $faskesId = $this->user()?->faskes_id;
        $obatId = $this->input('obat_id');

        return [
            'obat_id'         => ['sometimes', 'required', 'integer', 'exists:obat,id'],
            'jumlah'          => ['required', 'integer', 'min:0'],
            'tgl_kadaluwarsa' => ['required', 'date'],
            'no_batch'        => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('stok', 'no_batch')
                    ->ignore($stokId)
                    ->where(function ($query) use ($faskesId, $obatId) {
                        $query->where('faskes_id', $faskesId);
                        if ($obatId !== null) {
                            $query->where('obat_id', $obatId);
                        }

                        return $query;
                    }),
            ],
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
            'obat_id.exists'           => 'Obat yang dipilih tidak terdaftar dalam katalog.',
            'jumlah.required'          => 'Sisa jumlah stok wajib diisi.',
            'jumlah.integer'           => 'Sisa jumlah stok harus berupa angka bulat.',
            'jumlah.min'               => 'Sisa jumlah stok tidak boleh kurang dari 0.',
            'tgl_kadaluwarsa.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'tgl_kadaluwarsa.date'     => 'Format tanggal kedaluwarsa tidak valid.',
            'no_batch.required'        => 'Nomor batch tidak boleh kosong.',
            'no_batch.max'             => 'Nomor batch maksimal 50 karakter.',
            'no_batch.unique'          => 'Nomor batch tersebut sudah digunakan pada data stok lain.',
        ];
    }
}
