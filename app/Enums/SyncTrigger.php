<?php

namespace App\Enums;

enum SyncTrigger: string
{
    case System = 'system';
    case User = 'user';
    case Admin = 'admin';
    case Artisan = 'artisan';

    public function label(): string
    {
        return match ($this) {
            self::System => 'Sistem Otomatis',
            self::User => 'Pengguna',
            self::Admin => 'Administrator',
            self::Artisan => 'Perintah Artisan',
        };
    }
}
