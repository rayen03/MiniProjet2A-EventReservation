<?php

declare(strict_types=1);

namespace App\Exception;

final class DuplicateReservationException extends DomainException
{
    public function __construct(string $email, string $eventTitle)
    {
        parent::__construct(sprintf('A reservation for %s already exists for event "%s"', $email, $eventTitle));
    }
}
