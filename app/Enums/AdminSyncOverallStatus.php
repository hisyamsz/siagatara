<?php

namespace App\Enums;

enum AdminSyncOverallStatus: string
{
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';
}
