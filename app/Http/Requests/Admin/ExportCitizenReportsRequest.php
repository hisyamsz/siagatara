<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportCitizenReportsRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'category' => ['nullable', Rule::enum(ReportCategory::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'Status laporan tidak valid.',
            'category.enum' => 'Kategori laporan tidak valid.',
        ];
    }

    public function statusFilter(): ?ReportStatus
    {
        $value = $this->validated('status');

        return is_string($value) && $value !== '' ? ReportStatus::tryFrom($value) : null;
    }

    public function categoryFilter(): ?ReportCategory
    {
        $value = $this->validated('category');

        return is_string($value) && $value !== '' ? ReportCategory::tryFrom($value) : null;
    }
}
