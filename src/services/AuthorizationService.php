<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Identity;

final class AuthorizationService
{
    public function canViewVisits(Identity $user): bool
    {
        return $user->getRole() === 'client';
    }

    public function canViewPanel(Identity $user): bool
    {
        return in_array($user->getRole(), ['mechanic', 'admin'], true);
    }

    public function canViewRevenue(Identity $user): bool
    {
        return $user->getRole() === 'admin';
    }

    public function requireAccess(?Identity $user, string $area): Identity
    {
        if ($user === null) {
            throw new AccessDenied(401);
        }

        $allowed = match ($area) {
            'client' => $this->canViewVisits($user),
            'panel' => $this->canViewPanel($user),
            'revenue' => $this->canViewRevenue($user),
            default => false,
        };
        if (!$allowed) {
            throw new AccessDenied(403);
        }

        return $user;
    }
}
