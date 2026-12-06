<?php

namespace App\Http\Requests\User;

use App\Models\CitizenReport;
use Illuminate\Support\Facades\Gate;

class UpdateCitizenReportRequest extends StoreCitizenReportRequest
{
    public function authorize(): bool
    {
        $report = $this->route('citizenReport');
        $user = $this->user();

        return $user !== null
            && $report instanceof CitizenReport
            && Gate::forUser($user)->allows('update', $report);
    }
}
