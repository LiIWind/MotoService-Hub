<?php

declare(strict_types=1);

namespace App\Model;

final class User
{
    public function __construct(
        private readonly string $name,
        private readonly string $email,
        private readonly string $phone,
        private readonly ?int $id = null,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
