<?php

declare(strict_types=1);

namespace App\Exception;

final class OriginMismatchException extends AuthenticationException
{
    public function __construct(string $message = 'WebAuthn origin does not match')
    {
        parent::__construct($message);
    }
}
