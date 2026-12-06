<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ModerateCitizenReportRequest extends FormRequest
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
            'status' => [
                'required',
                Rule::in([
                    ReportStatus::Verified->value,
                    ReportStatus::Rejected->value,
                    ReportStatus::Resolved->value,
                ]),
            ],
            'admin_note' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $this->input('status') === ReportStatus::Rejected->value),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $report = $this->route('citizenReport');
                $targetValue = (string) $this->input('status', '');
                $targetStatus = ReportStatus::tryFrom($targetValue);

                if (! $report instanceof CitizenReport || $targetStatus === null) {
                    return;
                }

                if (! $report->status->canTransitionTo($targetStatus)) {
                    $validator->errors()->add(
                        'status',
                        "Transisi status dari \"{$report->status->label()}\" ke \"{$targetStatus->label()}\" tidak diizinkan."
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
            'status.required' => 'Tindakan moderasi wajib dipilih.',
            'status.in' => 'Status tujuan moderasi tidak valid.',
            'admin_note.required' => 'Catatan moderator wajib diisi saat menolak laporan.',
            'admin_note.max' => 'Catatan moderator maksimal 1000 karakter.',
        ];
    }
}
