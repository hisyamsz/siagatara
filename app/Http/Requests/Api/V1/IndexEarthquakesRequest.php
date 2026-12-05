<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\EarthquakeSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexEarthquakesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'min_magnitude' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'source_type' => ['nullable', 'string', Rule::in(array_column(EarthquakeSource::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'min_magnitude.numeric' => 'Magnitudo minimum harus berupa angka.',
            'min_magnitude.min' => 'Magnitudo minimum tidak boleh kurang dari 0.',
            'min_magnitude.max' => 'Magnitudo minimum tidak boleh lebih dari 10.',
            'source_type.in' => 'Sumber gempa tidak valid. Gunakan: auto, terkini, atau dirasakan.',
            'search.max' => 'Kata kunci pencarian wilayah maksimal 100 karakter.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa bilangan bulat.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ];
    }

    public function sourceTypeEnum(): ?EarthquakeSource
    {
        $value = $this->validated('source_type');

        return is_string($value) && $value !== '' ? EarthquakeSource::from($value) : null;
    }
}
