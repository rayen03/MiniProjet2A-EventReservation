<?php

declare(strict_types=1);

namespace App\Exception;

final class EventFullException extends DomainException
{
    public function __construct(string $message = 'Event has no remaining seats')
    {
        parent::__construct($message);
    }
}
