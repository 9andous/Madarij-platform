<?php

namespace App\Enums;

enum Role: string
{
    case Applicant = 'applicant';
    case Committee = 'committee';
    case Supervisor = 'supervisor';
    case Reviewer = 'reviewer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Applicant => 'متقدمة',
            self::Committee => 'عضو لجنة الفرز',
            self::Supervisor => 'مشرف',
            self::Reviewer => 'محكّم',
            self::Admin => 'الإدارة',
        };
    }

    /**
     * Team roles are created by the administration and need a second factor
     * (docs/security/access-matrix.md).
     */
    public function isTeam(): bool
    {
        return $this !== self::Applicant;
    }
}
