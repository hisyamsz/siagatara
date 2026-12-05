<?php

namespace App\Enums;

enum ExternalFetchStatus: string
{
    case Ok = 'ok';
    case Stale = 'stale';
    case NotFound = 'not_found';
    case Unavailable = 'unavailable';
}
