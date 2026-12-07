<?php

namespace App\Http\Requests\Api\V1;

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

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(array_column(ReportCategory::cases(), 'value'))],
            'severity' => ['required', 'string', Rule::in(array_column(ReportSeverity::cases(), 'value'))],
            'location_name' => ['required', 'string', 'max:150'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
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
                        'earthquake_id',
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
            'category.in' => 'Kategori laporan tidak valid. Gunakan: gempa, banjir, angin_kencang, hujan_ekstrem, atau longsor.',
            'severity.required' => 'Tingkat dampak wajib dipilih.',
            'severity.in' => 'Tingkat keparahan tidak valid. Gunakan: rendah, sedang, atau tinggi.',
            'location_name.required' => 'Nama lokasi kejadian wajib diisi.',
            'location_name.string' => 'Nama lokasi kejadian harus berupa teks.',
            'location_name.max' => 'Nama lokasi kejadian maksimal 150 karakter.',
            'latitude.required' => 'Koordinat lintang lokasi wajib diisi.',
            'latitude.numeric' => 'Koordinat lintang harus berupa angka.',
            'latitude.between' => 'Koordinat lintang harus berada di antara -90 hingga 90.',
            'longitude.required' => 'Koordinat bujur lokasi wajib diisi.',
            'longitude.numeric' => 'Koordinat bujur harus berupa angka.',
            'longitude.between' => 'Koordinat bujur harus berada di antara -180 hingga 180.',
            'description.required' => 'Deskripsi kondisi lapangan wajib diisi.',
            'description.string' => 'Deskripsi kondisi lapangan harus berupa teks.',
            'description.min' => 'Deskripsi kondisi lapangan minimal 10 karakter.',
            'description.max' => 'Deskripsi kondisi lapangan maksimal 2000 karakter.',
            'earthquake_id.integer' => 'ID gempa BMKG harus berupa bilangan bulat.',
            'earthquake_id.exists' => 'Data gempa BMKG yang dipilih tidak ditemukan.',
            'weather_alert_id.integer' => 'ID peringatan dini cuaca BMKG harus berupa bilangan bulat.',
            'weather_alert_id.exists' => 'Peringatan dini cuaca BMKG yang dipilih tidak ditemukan.',
        ];
    }
}
