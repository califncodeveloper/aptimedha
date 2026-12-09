<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case BlogEditor = 'blog_editor';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::BlogEditor => 'Blog Editor',
            self::User => 'User',
        };
    }
}
