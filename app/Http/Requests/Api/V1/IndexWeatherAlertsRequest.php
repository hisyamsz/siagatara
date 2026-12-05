<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class IndexWeatherAlertsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('active_only')) {
            return;
        }

        $rawValue = $this->query('active_only');

        if ($rawValue === null || $rawValue === '') {
            $this->merge(['active_only' => null]);

            return;
        }

        $parsed = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed !== null) {
            $this->merge(['active_only' => $parsed]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'active_only' => ['nullable', 'boolean'],
            'province' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'active_only.boolean' => 'Parameter active_only harus bernilai true, false, 1, atau 0.',
            'province.max' => 'Nama provinsi maksimal 100 karakter.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa bilangan bulat.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ];
    }

    public function activeOnly(): bool
    {
        $value = $this->validated('active_only');

        return $value === null ? true : (bool) $value;
    }
}
