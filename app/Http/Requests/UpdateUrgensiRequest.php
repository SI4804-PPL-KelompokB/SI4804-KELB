<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUrgensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->hasRole(['admin', 'dinkes']);
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nama_level' => [
                'required',
                'string',
                'max:50',
                Rule::unique('urgensi', 'nama_level')->ignore($id),
            ],
            'batas_waktu_jam' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_level.required' => 'Nama tingkat urgensi wajib diisi.',
            'nama_level.string' => 'Nama tingkat urgensi harus berupa teks.',
            'nama_level.max' => 'Nama tingkat urgensi maksimal 50 karakter.',
            'nama_level.unique' => 'Nama tingkat urgensi sudah digunakan.',
            'batas_waktu_jam.required' => 'Batas waktu jam wajib diisi.',
            'batas_waktu_jam.integer' => 'Batas waktu jam harus berupa angka bulat positif.',
            'batas_waktu_jam.min' => 'Batas waktu jam minimal 1 jam.',
        ];
    }
}
