<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStokRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan menginput stok obat internal.
     * Sesuai F7 & Use Case Diagram: Faskes dan Penyedia yang terikat pada faskes_id.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['faskes', 'penyedia']) && $user->faskes_id !== null;
    }

    /**
     * Aturan validasi input stok baru.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $faskesId = $this->user()?->faskes_id;
        $obatId = $this->input('obat_id');

        return [
            'obat_id'         => ['required', 'integer', 'exists:obat,id'],
            'jumlah'          => ['required', 'integer', 'min:1'],
            'tgl_kadaluwarsa' => ['required', 'date'],
            'no_batch'        => [
                'required',
                'string',
                'max:50',
                Rule::unique('stok', 'no_batch')->where(function ($query) use ($faskesId, $obatId) {
                    return $query->where('faskes_id', $faskesId)
                        ->where('obat_id', $obatId);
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
            'obat_id.required'         => 'Jenis obat wajib dipilih.',
            'obat_id.exists'           => 'Obat yang dipilih tidak terdaftar dalam katalog.',
            'jumlah.required'          => 'Jumlah stok wajib diisi.',
            'jumlah.integer'           => 'Jumlah stok harus berupa angka bulat.',
            'jumlah.min'               => 'Jumlah stok baru minimal 1 unit.',
            'tgl_kadaluwarsa.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'tgl_kadaluwarsa.date'     => 'Format tanggal kedaluwarsa tidak valid.',
            'no_batch.required'        => 'Nomor batch wajib diisi.',
            'no_batch.max'             => 'Nomor batch maksimal 50 karakter.',
            'no_batch.unique'          => 'Nomor batch tersebut sudah terdaftar untuk obat ini di fasilitas Anda.',
        ];
    }
}
