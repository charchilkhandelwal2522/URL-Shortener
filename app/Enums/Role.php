<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Member = 'member';
    case Sales = 'sales';
    case Manager = 'manager';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
