<?php

namespace App\Http\Requests\Api\V1;

use App\Services\WatchedLocationLifecycleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWatchedLocationRequest extends FormRequest
{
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
            'label' => ['required', 'string', 'max:100'],
            'adm4_code' => ['required', 'string', 'regex:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/'],
            'province' => ['nullable', 'string', 'max:120'],
            'regency' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'village' => ['nullable', 'string', 'max:120'],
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

                if ($user === null) {
                    return;
                }

                $errors = app(WatchedLocationLifecycleService::class)
                    ->getCreationConstraintErrors($user, (string) $this->input('adm4_code', ''));

                foreach ($errors as $field => $message) {
                    $validator->errors()->add($field, $message);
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
            'label.required' => 'Label lokasi wajib diisi.',
            'label.max' => 'Label lokasi maksimal 100 karakter.',
            'adm4_code.required' => 'Kode wilayah adm4 wajib diisi.',
            'adm4_code.regex' => 'Format kode wilayah adm4 tidak valid. Gunakan format XX.XX.XX.XXXX.',
            'province.max' => 'Nama provinsi maksimal 120 karakter.',
            'regency.max' => 'Nama kabupaten/kota maksimal 120 karakter.',
            'district.max' => 'Nama kecamatan maksimal 120 karakter.',
            'village.max' => 'Nama kelurahan/desa maksimal 120 karakter.',
        ];
    }
}
