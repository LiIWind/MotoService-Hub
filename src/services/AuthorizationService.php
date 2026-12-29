<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Identity;

final class AuthorizationService
{
    public static function canViewVisits(Identity $user): bool
    {
        return $user->getRole() === 'client';
    }

    public static function canViewPanel(Identity $user): bool
    {
        return in_array($user->getRole(), ['mechanic', 'admin'], true);
    }

    public static function canViewRevenue(Identity $user): bool
    {
        return $user->getRole() === 'admin';
    }

    public static function canManageUsers(Identity $user): bool
    {
        return $user->getRole() === 'admin';
    }

    public function requireAccess(?Identity $user, string $area): Identity
    {
        if ($user === null) {
            throw new AccessDenied(401);
        }

        $allowed = match ($area) {
            'client' => self::canViewVisits($user),
            'panel' => self::canViewPanel($user),
            'revenue' => self::canViewRevenue($user),
            'users' => self::canManageUsers($user),
            default => false,
        };
        if (!$allowed) {
            throw new AccessDenied(403);
        }

        return $user;
    }
}
