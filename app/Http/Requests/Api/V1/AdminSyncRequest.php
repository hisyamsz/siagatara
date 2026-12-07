<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AdminSyncScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSyncRequest extends FormRequest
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
            'source' => ['nullable', 'string', Rule::enum(AdminSyncScope::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.string' => 'Parameter sumber sinkronisasi harus berupa teks.',
            'source.Illuminate\Validation\Rules\Enum' => 'Sumber sinkronisasi tidak valid. Gunakan: all, gempa, atau nowcast.',
        ];
    }

    public function source(): AdminSyncScope
    {
        $value = $this->validated('source');

        return is_string($value)
            ? (AdminSyncScope::tryFrom($value) ?? AdminSyncScope::All)
            : AdminSyncScope::All;
    }
}
