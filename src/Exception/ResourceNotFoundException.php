<?php

declare(strict_types=1);

namespace App\Exception;

final class ResourceNotFoundException extends DomainException
{
    public function __construct(string $resource, string $id)
    {
        parent::__construct(sprintf('%s with id %s not found', $resource, $id));
    }
}
