<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRekomendasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->hasRole(['admin', 'dinkes'])
            && (bool) $user->is_active;
    }

    public function rules(): array
    {
        return [
            'permintaan_id' => ['required', 'integer', 'exists:permintaan,id'],
            'penyedia_faskes_id' => ['required', 'integer', 'exists:faskes,id'],
            'penawaran_item_id' => ['nullable', 'integer', 'exists:penawaran_item,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'permintaan_id.required' => 'Dokumen permintaan darurat wajib dipilih.',
            'permintaan_id.exists' => 'Dokumen permintaan tidak ditemukan.',
            'penyedia_faskes_id.required' => 'Fasilitas kesehatan penyedia wajib dipilih.',
            'penyedia_faskes_id.exists' => 'Fasilitas kesehatan penyedia tidak ditemukan.',
            'penawaran_item_id.exists' => 'Item penawaran surplus tidak ditemukan.',
            'catatan.max' => 'Catatan instruksi maksimal 1000 karakter.',
        ];
    }
}
