<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use App\Models\User;

class CitizenReportPolicy
{
    public function update(User $user, CitizenReport $citizenReport): bool
    {
        return $citizenReport->user_id === $user->id
            && $citizenReport->status === ReportStatus::Pending;
    }

    public function delete(User $user, CitizenReport $citizenReport): bool
    {
        return $citizenReport->user_id === $user->id
            && $citizenReport->status === ReportStatus::Pending;
    }
}
