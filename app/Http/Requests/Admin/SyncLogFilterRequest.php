<?php

namespace App\Http\Requests\Admin;

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'source' => ['nullable', Rule::enum(SyncSource::class)],
            'status' => ['nullable', Rule::enum(SyncStatus::class)],
            'triggered_by' => ['nullable', Rule::enum(SyncTrigger::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source.enum' => 'Sumber sinkronisasi BMKG tidak valid.',
            'status.enum' => 'Status sinkronisasi tidak valid.',
            'triggered_by.enum' => 'Pemicu sinkronisasi tidak valid.',
        ];
    }
}
