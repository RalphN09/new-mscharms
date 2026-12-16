<?php

namespace App\Enums;

/**
 * What an account may do. The first account ever created is the Owner (main admin);
 * every later one starts as a Customer. Only the Owner makes, edits or removes Admins
 * (/admin/team); `php artisan app:make-owner` recovers access from the terminal.
 */
enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Admin => 'Admin',
            self::Owner => 'Main admin',
        };
    }
}
