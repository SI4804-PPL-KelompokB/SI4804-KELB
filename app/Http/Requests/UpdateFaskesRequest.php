<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest untuk memperbarui data Fasilitas Kesehatan (PBI-02).
 * Dipakai bersama oleh Web Controller dan API Controller.
 */
class UpdateFaskesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Hanya admin dan dinkes yang dapat mengubah data faskes.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['admin', 'dinkes']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_faskes' => ['required', 'string', 'max:255'],
            'jenis'       => ['required', 'string', 'in:Puskesmas,Rumah Sakit,Klinik,Gudang Farmasi'],
            'alamat'      => ['nullable', 'string', 'max:1000'],
            'kota'        => ['nullable', 'string', 'max:255'],
            'telepon'     => ['nullable', 'string', 'max:30'],
            'wilayah_id'  => ['nullable', 'integer', 'exists:wilayah,id'],
            'latitude'    => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'   => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_faskes.required' => 'Nama fasilitas kesehatan wajib diisi.',
            'nama_faskes.max'      => 'Nama faskes maksimal 255 karakter.',
            'jenis.required'       => 'Jenis faskes wajib dipilih.',
            'jenis.in'             => 'Jenis faskes yang dipilih tidak valid. Pilih: Puskesmas, Rumah Sakit, Klinik, atau Gudang Farmasi.',
            'alamat.max'           => 'Alamat maksimal 1000 karakter.',
            'kota.max'             => 'Nama kota maksimal 255 karakter.',
            'telepon.max'          => 'Nomor telepon maksimal 30 karakter.',
            'wilayah_id.integer'   => 'Wilayah harus berupa ID yang valid.',
            'wilayah_id.exists'    => 'Wilayah yang dipilih tidak terdaftar dalam sistem.',
            'latitude.numeric'     => 'Latitude harus berupa angka.',
            'latitude.between'     => 'Latitude harus di antara -90 dan 90.',
            'longitude.numeric'    => 'Longitude harus berupa angka.',
            'longitude.between'    => 'Longitude harus di antara -180 dan 180.',
        ];
    }
}
