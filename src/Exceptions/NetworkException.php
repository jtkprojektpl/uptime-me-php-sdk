<?php

declare(strict_types=1);

namespace UptimeMe\Exceptions;

final class NetworkException extends UptimeMeException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
