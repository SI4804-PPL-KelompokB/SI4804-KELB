<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePenawaranItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stok_id'         => ['sometimes', 'nullable', 'integer', 'exists:stok,id'],
            'jumlah'          => ['required', 'integer', 'min:1'],
            'tgl_kadaluwarsa' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.required'               => 'Jumlah/sisa stok wajib diisi.',
            'jumlah.integer'                => 'Jumlah/sisa stok harus berupa angka bulat.',
            'jumlah.min'                    => 'Jumlah/sisa stok minimal 1.',
            'tgl_kadaluwarsa.required'      => 'Tanggal kedaluwarsa wajib diisi.',
            'tgl_kadaluwarsa.date'          => 'Format tanggal kedaluwarsa tidak valid.',
            'tgl_kadaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh di masa lalu (obat harus masih aktif/belum kedaluwarsa).',
        ];
    }
}
