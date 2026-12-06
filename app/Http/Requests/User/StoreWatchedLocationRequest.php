<?php

namespace App\Http\Requests\User;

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
            'province' => ['required', 'string', 'max:120'],
            'regency' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'village' => ['required', 'string', 'max:120'],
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
            'adm4_code.required' => 'Silakan pilih kelurahan atau desa hingga tingkat adm4.',
            'adm4_code.regex' => 'Format kode wilayah adm4 tidak valid.',
            'province.required' => 'Provinsi wajib dipilih.',
            'regency.required' => 'Kabupaten atau kota wajib dipilih.',
            'district.required' => 'Kecamatan wajib dipilih.',
            'village.required' => 'Kelurahan atau desa wajib dipilih.',
        ];
    }
}
