<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Account
{
    public function __construct(
        private int $id,
        private string $name,
        private string $email,
        private string $role,
        private bool $blocked,
        private int $authVersion,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public function getAuthVersion(): int
    {
        return $this->authVersion;
    }
}
