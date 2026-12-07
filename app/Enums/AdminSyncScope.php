<?php

namespace App\Enums;

enum AdminSyncScope: string
{
    case All = 'all';
    case Gempa = 'gempa';
    case Nowcast = 'nowcast';
}
