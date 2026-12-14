<?php

namespace App\Http\Requests\Concerns;

use App\Models\PicFaskes;
use App\Models\User;
use Illuminate\Validation\Rule;

trait ValidatesPegawai
{
    protected function prepareForValidation(): void
    {
        $normalizeEmpty = static function (mixed $value): mixed {
            if (! is_string($value)) {
                return $value;
            }

            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        };

        $merged = [];

        foreach (['nama_lengkap', 'jabatan', 'catatan'] as $field) {
            if ($this->has($field)) {
                $merged[$field] = $normalizeEmpty($this->input($field));
            }
        }

        foreach (['nip', 'telepon', 'faskes_id'] as $nullableField) {
            if ($this->has($nullableField)) {
                $merged[$nullableField] = $normalizeEmpty($this->input($nullableField));
            }
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $merged['email'] = strtolower(trim($this->input('email')));
        }

        if ($this->has('role') && is_string($this->input('role'))) {
            $merged['role'] = strtolower(trim($this->input('role')));
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function sharedPegawaiRules(?int $userId, ?int $picId, ?User $actor): array
    {
        $allowedRoles = ($actor && $actor->hasRole('admin'))
            ? PicFaskes::ROLES
            : ['dinkes', 'faskes', 'penyedia'];

        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'nip'          => ['nullable', 'string', 'max:50', Rule::unique('pic_faskes', 'nip')->ignore($picId)],
            'jabatan'      => ['required', 'string', 'max:120'],
            'telepon'      => ['nullable', 'string', 'max:30', Rule::unique('pic_faskes', 'telepon')->ignore($picId)],
            'role'         => ['required', 'string', Rule::in($allowedRoles)],
            'faskes_id'    => [
                'nullable',
                Rule::requiredIf(fn () => in_array($this->input('role'), ['faskes', 'penyedia'], true)),
                'integer',
                'exists:faskes,id',
            ],
            'status_aktif' => ['nullable', 'boolean'],
            'catatan'      => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function sharedPegawaiMessages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap pegawai/PIC wajib diisi.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 255 karakter.',
            'email.required'        => 'Alamat email login wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email tersebut sudah terdaftar pada akun lain.',
            'nip.unique'            => 'NIP sudah terdaftar pada pegawai/PIC lain.',
            'nip.max'               => 'NIP maksimal 50 karakter.',
            'jabatan.required'      => 'Jabatan pegawai/PIC wajib diisi.',
            'jabatan.max'           => 'Jabatan maksimal 120 karakter.',
            'telepon.unique'        => 'Nomor telepon sudah terdaftar pada pegawai/PIC lain.',
            'telepon.max'           => 'Nomor telepon maksimal 30 karakter.',
            'role.required'         => 'Peran akun wajib dipilih.',
            'role.in'               => 'Peran akun yang dipilih tidak valid atau tidak diizinkan.',
            'faskes_id.required'    => 'Fasilitas kesehatan wajib dipilih untuk peran Faskes atau Penyedia.',
            'faskes_id.integer'     => 'Fasilitas kesehatan harus berupa ID yang valid.',
            'faskes_id.exists'      => 'Fasilitas kesehatan yang dipilih tidak terdaftar dalam sistem.',
            'status_aktif.boolean'  => 'Status aktif harus berupa nilai boolean yang valid.',
            'catatan.max'           => 'Catatan maksimal 1000 karakter.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.min'          => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
