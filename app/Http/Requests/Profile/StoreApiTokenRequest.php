<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreApiTokenRequest extends FormRequest
{
    public const MAX_TOKENS_PER_USER = 10;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if ($user !== null && $user->tokens()->count() >= self::MAX_TOKENS_PER_USER) {
                    $validator->errors()->add(
                        'quota',
                        'Batas maksimal 10 token API aktif per akun telah tercapai. Cabut salah satu token terlebih dahulu.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama token wajib diisi.',
            'name.max' => 'Nama token maksimal 100 karakter.',
        ];
    }
}
