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

    /**
     * Rapikan input sebelum divalidasi: plat nomor huruf besar tanpa spasi ganda,
     * nama dan telepon tanpa spasi berlebih.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_kurir' => is_string($this->nama_kurir) ? trim(preg_replace('/\s+/', ' ', $this->nama_kurir)) : $this->nama_kurir,
            'plat_nomor' => is_string($this->plat_nomor) ? strtoupper(trim(preg_replace('/\s+/', ' ', $this->plat_nomor))) : $this->plat_nomor,
            'nomor_telepon' => is_string($this->nomor_telepon) ? trim($this->nomor_telepon) : $this->nomor_telepon,
        ]);
    }

    public function rules(): array
    {
        $routeModel = $this->route('kendaraan');
        $id = $this->route('id') ?? (is_object($routeModel) ? $routeModel->getKey() : $routeModel);

        return [
            'nama_kurir' => ['required', 'string', 'max:255'],
            'jenis_kendaraan' => ['required', 'string', Rule::in(Kendaraan::JENIS_KENDARAAN)],
            'plat_nomor' => ['required', 'string', 'max:20', Rule::unique('kendaraan', 'plat_nomor')->ignore($id)],
            'nomor_telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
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
            'nomor_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda + atau -, minimal 8 digit.',
            'status.required' => 'Status kendaraan wajib dipilih.',
            'status.in' => 'Status kendaraan yang dipilih tidak valid.',
        ];
    }
}
