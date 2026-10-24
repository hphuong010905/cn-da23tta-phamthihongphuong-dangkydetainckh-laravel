<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Lecturer = 'lecturer';
    case SchoolStaff = 'school_staff';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Sinh viên',
            self::Lecturer => 'Giảng viên',
            self::SchoolStaff => 'Cán bộ quản lý NCKH',
            self::Admin => 'Quản trị viên',
        };
    }
}
