<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCitizenReportsRequest extends FormRequest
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
            'category' => ['nullable', 'string', Rule::in(array_column(ReportCategory::cases(), 'value'))],
            'severity' => ['nullable', 'string', Rule::in(array_column(ReportSeverity::cases(), 'value'))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.in' => 'Kategori laporan tidak valid. Gunakan: gempa, banjir, angin_kencang, hujan_ekstrem, atau longsor.',
            'severity.in' => 'Tingkat keparahan tidak valid. Gunakan: rendah, sedang, atau tinggi.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa bilangan bulat.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ];
    }
}
