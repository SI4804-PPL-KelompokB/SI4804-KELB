<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePenawaranItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'obat_id'         => ['required', 'integer', 'exists:obat,id'],
            'stok_id'         => ['nullable', 'integer', 'exists:stok,id'],
            'jumlah'          => ['required', 'integer', 'min:1'],
            'tgl_kadaluwarsa' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'obat_id.required'              => 'Obat wajib dipilih.',
            'obat_id.exists'                => 'Obat yang dipilih tidak terdaftar di sistem.',
            'jumlah.required'               => 'Jumlah unit obat surplus wajib diisi.',
            'jumlah.integer'                => 'Jumlah unit harus berupa angka bulat.',
            'jumlah.min'                    => 'Jumlah unit minimal 1.',
            'tgl_kadaluwarsa.required'      => 'Tanggal kedaluwarsa wajib diisi.',
            'tgl_kadaluwarsa.date'          => 'Format tanggal kedaluwarsa tidak valid.',
            'tgl_kadaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh di masa lalu (obat harus masih aktif/belum kedaluwarsa).',
        ];
    }
}
