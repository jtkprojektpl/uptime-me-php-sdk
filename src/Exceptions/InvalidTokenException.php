<?php

declare(strict_types=1);

namespace UptimeMe\Exceptions;

final class InvalidTokenException extends UptimeMeException
{
    public function __construct(string $token)
    {
        parent::__construct(sprintf('Invalid heartbeat token: "%s". Token must be a non-empty alphanumeric string.', $token));
    }
}
