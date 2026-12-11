<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPegawai;
use App\Models\PicFaskes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePegawaiRequest extends FormRequest
{
    use ValidatesPegawai;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', PicFaskes::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $passwordRules = ['required', 'string', 'min:8'];
        if ($this->has('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        return array_merge(
            $this->sharedPegawaiRules(null, null, $this->user()),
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
}
