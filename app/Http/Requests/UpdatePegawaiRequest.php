<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPegawai;
use App\Models\PicFaskes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePegawaiRequest extends FormRequest
{
    use ValidatesPegawai;

    private ?PicFaskes $resolvedPegawai = null;

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $pic = $this->resolveTargetPegawai();
        if (! $pic) {
            return $user->hasRole(['admin', 'dinkes']);
        }

        return $user->can('update', $pic);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pic = $this->resolveTargetPegawai();

        $passwordRules = ['nullable', 'string', 'min:8'];
        if ($this->filled('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        return array_merge(
            $this->sharedPegawaiRules($pic?->user_id, $pic?->id, $this->user()),
            ['password' => $passwordRules]
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->sharedPegawaiMessages();
    }

    private function resolveTargetPegawai(): ?PicFaskes
    {
        if ($this->resolvedPegawai !== null) {
            return $this->resolvedPegawai;
        }

        $routeParam = $this->route('pegawai') ?? $this->route('id');
        if ($routeParam instanceof PicFaskes) {
            return $this->resolvedPegawai = $routeParam->loadMissing('user');
        }

        if ($routeParam === null || $routeParam === '') {
            return null;
        }

        return $this->resolvedPegawai = PicFaskes::with('user')->find($routeParam);
    }
}
