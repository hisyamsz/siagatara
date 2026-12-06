<?php

namespace App\Http\Requests\Public;

use App\Enums\EarthquakeSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EarthquakeFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'min_magnitude' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'source_type' => ['nullable', Rule::enum(EarthquakeSource::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
