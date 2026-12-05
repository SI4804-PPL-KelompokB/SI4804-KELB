<?php

namespace App\Http\Requests;

use App\Models\Persetujuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersetujuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! (bool) $user->is_active) {
            return false;
        }

        if ($user->hasRole(['admin', 'dinkes'])) {
            return true;
        }

        return $user->hasRole(['penyedia', 'faskes']) && $user->faskes_id !== null;
    }

    public function rules(): array
    {
        return [
            'rekomendasi_id' => ['required', 'integer', 'exists:rekomendasi,id'],
            'status' => [
                'required',
                'string',
                Rule::in([Persetujuan::STATUS_DISETUJUI, Persetujuan::STATUS_DITOLAK]),
            ],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rekomendasi_id.required' => 'Rekomendasi distribusi wajib dipilih.',
            'rekomendasi_id.integer' => 'Format ID rekomendasi tidak valid.',
            'rekomendasi_id.exists' => 'Data rekomendasi distribusi tidak ditemukan.',
            'status.required' => 'Status tanggapan kesediaan wajib dipilih.',
            'status.in' => 'Status tanggapan harus disetujui atau ditolak.',
            'catatan.max' => 'Catatan kesediaan maksimal 1000 karakter.',
        ];
    }
}
