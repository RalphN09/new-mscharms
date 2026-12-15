<?php

namespace App\Enums;

/**
 * What an account may do. Only `php artisan app:make-admin` grants Admin.
 */
enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Admin => 'Admin',
        };
    }
}
