<?php

declare(strict_types=1);

namespace App\Model;

final readonly class LoginCredentials
{
    public function __construct(private Identity $identity, private string $hash)
    {
    }

    public function getIdentity(): Identity
    {
        return $this->identity;
    }

    public function getHash(): string
    {
        return $this->hash;
    }
}
