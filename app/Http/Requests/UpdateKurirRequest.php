<?php

namespace App\Http\Requests;

use App\Models\Kendaraan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKurirRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && $user->hasRole(['penyedia', 'faskes'])
            && (bool) $user->is_active
            && $user->faskes_id !== null;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nama_kurir' => ['required', 'string', 'max:255'],
            'jenis_kendaraan' => ['required', 'string', Rule::in(Kendaraan::JENIS_KENDARAAN)],
            'plat_nomor' => ['required', 'string', 'max:20', Rule::unique('kendaraan', 'plat_nomor')->ignore($id)],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string', Rule::in(array_keys(Kendaraan::STATUS))],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kurir.required' => 'Nama kurir wajib diisi.',
            'jenis_kendaraan.required' => 'Jenis kendaraan wajib dipilih.',
            'jenis_kendaraan.in' => 'Jenis kendaraan yang dipilih tidak valid.',
            'plat_nomor.required' => 'Plat nomor wajib diisi.',
            'plat_nomor.unique' => 'Plat nomor sudah terdaftar oleh kendaraan lain.',
            'status.required' => 'Status kendaraan wajib dipilih.',
            'status.in' => 'Status kendaraan yang dipilih tidak valid.',
        ];
    }
}
