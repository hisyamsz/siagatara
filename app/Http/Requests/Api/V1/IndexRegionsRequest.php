<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexRegionsRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    private const PARENT_PATTERNS = [
        'regencies' => '/^\d{2}$/',
        'districts' => '/^\d{2}\.\d{2}$/',
        'villages' => '/^\d{2}\.\d{2}\.\d{2}$/',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'level' => (string) $this->route('level'),
            'parent' => trim((string) $this->query('parent', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $level = (string) $this->route('level');
        $parentRules = ['nullable', 'string'];

        if (isset(self::PARENT_PATTERNS[$level])) {
            $parentRules = ['required', 'string', 'regex:'.self::PARENT_PATTERNS[$level]];
        }

        return [
            'level' => ['required', 'string', Rule::in(['provinces', 'regencies', 'districts', 'villages'])],
            'parent' => $parentRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $level = (string) $this->route('level');

        return [
            'level.in' => 'Level wilayah tidak valid. Gunakan: provinces, regencies, districts, atau villages.',
            'parent.required' => "Parameter parent wajib diisi untuk level {$level}.",
            'parent.regex' => "Format parameter parent tidak valid untuk level {$level}.",
        ];
    }
}
