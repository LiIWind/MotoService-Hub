<?php

declare(strict_types=1);

namespace App\Service;

final class AccessDenied extends \RuntimeException
{
    public function __construct(int $status)
    {
        parent::__construct('Brak dostępu.', $status);
    }
}
