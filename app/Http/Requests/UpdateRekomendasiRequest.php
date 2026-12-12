<?php

namespace App\Http\Requests;

use App\Models\Rekomendasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRekomendasiRequest extends FormRequest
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
            'penyedia_faskes_id' => ['required', 'integer', 'exists:faskes,id'],
            'penawaran_item_id' => ['nullable', 'integer', 'exists:penawaran_item,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    Rekomendasi::STATUS_MENUNGGU,
                    Rekomendasi::STATUS_DISETUJUI,
                    Rekomendasi::STATUS_DITOLAK,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'penyedia_faskes_id.required' => 'Fasilitas kesehatan penyedia baru wajib dipilih.',
            'penyedia_faskes_id.exists' => 'Fasilitas kesehatan penyedia tidak ditemukan.',
            'penawaran_item_id.exists' => 'Item penawaran surplus tidak ditemukan.',
            'status.in' => 'Status rekomendasi tidak valid.',
            'catatan.max' => 'Catatan instruksi maksimal 1000 karakter.',
        ];
    }
}
