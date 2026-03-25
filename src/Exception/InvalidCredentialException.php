<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidCredentialException extends AuthenticationException
{
    public function __construct(string $message = 'Invalid WebAuthn credential')
    {
        parent::__construct($message);
    }
}
