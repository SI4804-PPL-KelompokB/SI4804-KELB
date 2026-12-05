<?php

namespace App\Http\Requests;

use App\Models\Persetujuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePersetujuanRequest extends FormRequest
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
            'catatan' => ['nullable', 'string', 'max:1000'],
            'status' => [
                'nullable',
                'string',
                Rule::in([Persetujuan::STATUS_DISETUJUI, Persetujuan::STATUS_DITOLAK]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.max' => 'Catatan kesediaan maksimal 1000 karakter.',
            'status.in' => 'Status tanggapan harus disetujui atau ditolak.',
        ];
    }
}
