<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class WeatherExplorerRequest extends FormRequest
{
    public const DEFAULT_ADM4 = '31.71.03.1001';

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
            'adm4' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function resolvedAdm4(?string $fallback = null): string
    {
        $candidate = trim((string) $this->validated('adm4', ''));

        if (preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $candidate) === 1) {
            return $candidate;
        }

        return $fallback ?: self::DEFAULT_ADM4;
    }
}
