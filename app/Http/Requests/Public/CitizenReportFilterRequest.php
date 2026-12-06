<?php

namespace App\Http\Requests\Public;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CitizenReportFilterRequest extends FormRequest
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
            'category' => ['nullable', Rule::enum(ReportCategory::class)],
            'severity' => ['nullable', Rule::enum(ReportSeverity::class)],
        ];
    }
}
