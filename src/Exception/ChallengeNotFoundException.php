<?php

declare(strict_types=1);

namespace App\Exception;

final class ChallengeNotFoundException extends AuthenticationException
{
    public function __construct(string $message = 'WebAuthn challenge not found in session')
    {
        parent::__construct($message);
    }
}
