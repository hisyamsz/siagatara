<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StatsSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'days' => ['nullable', 'integer', 'in:7,14'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.integer' => 'Parameter rentang hari harus berupa angka.',
            'days.in' => 'Parameter rentang hari hanya mendukung nilai 7 atau 14 hari.',
        ];
    }

    public function days(): int
    {
        return (int) ($this->validated('days') ?? 14);
    }
}
