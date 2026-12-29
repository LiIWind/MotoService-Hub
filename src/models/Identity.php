<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Identity
{
    public function __construct(
        private int $id,
        private string $name,
        private string $role,
        private int $authVersion = 0,
    ) {
        if ($id < 1 || $authVersion < 0 || !in_array($role, ['client', 'mechanic', 'admin'], true)) {
            throw new \InvalidArgumentException('Nieprawidłowa tożsamość.');
        }
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getAuthVersion(): int
    {
        return $this->authVersion;
    }
}
