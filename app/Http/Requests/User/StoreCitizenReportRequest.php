<?php

namespace App\Http\Requests\User;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCitizenReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $reference = trim((string) $this->input('bmkg_reference', ''));

        if ($reference === '') {
            return;
        }

        if (preg_match('/^(earthquake|weather_alert):(\d+)$/', $reference, $matches) !== 1) {
            return;
        }

        $targetField = $matches[1] === 'earthquake' ? 'earthquake_id' : 'weather_alert_id';

        if (! $this->filled($targetField)) {
            $this->merge([
                $targetField => (int) $matches[2],
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(ReportCategory::class)],
            'severity' => ['required', Rule::enum(ReportSeverity::class)],
            'location_name' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'bmkg_reference' => ['nullable', 'regex:/^(earthquake|weather_alert):\d+$/'],
            'earthquake_id' => ['nullable', 'integer', 'exists:earthquakes,id'],
            'weather_alert_id' => ['nullable', 'integer', 'exists:weather_alerts,id'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('earthquake_id') && $this->filled('weather_alert_id')) {
                    $validator->errors()->add(
                        'bmkg_reference',
                        'Pilih maksimal satu tautan referensi BMKG (gempa atau peringatan dini cuaca).'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Kategori kejadian wajib dipilih.',
            'severity.required' => 'Tingkat dampak wajib dipilih.',
            'location_name.required' => 'Nama lokasi kejadian wajib diisi.',
            'location_name.max' => 'Nama lokasi kejadian maksimal 150 karakter.',
            'latitude.required' => 'Silakan tentukan titik lokasi laporan pada peta.',
            'latitude.between' => 'Koordinat lintang tidak valid.',
            'longitude.required' => 'Silakan tentukan titik lokasi laporan pada peta.',
            'longitude.between' => 'Koordinat bujur tidak valid.',
            'description.required' => 'Deskripsi kondisi lapangan wajib diisi.',
            'description.min' => 'Deskripsi kondisi lapangan minimal 10 karakter.',
            'description.max' => 'Deskripsi kondisi lapangan maksimal 2000 karakter.',
            'bmkg_reference.regex' => 'Format referensi BMKG tidak valid.',
            'earthquake_id.exists' => 'Data gempa BMKG yang dipilih tidak ditemukan.',
            'weather_alert_id.exists' => 'Peringatan dini cuaca BMKG yang dipilih tidak ditemukan.',
        ];
    }
}
