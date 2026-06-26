<?php

declare(strict_types=1);

namespace UptimeMe\Http;

use UptimeMe\Exceptions\ApiException;
use UptimeMe\Exceptions\NetworkException;

interface HttpClientInterface
{
    /**
     * Perform a GET request.
     *
     * @throws NetworkException on connection failure
     * @throws ApiException     on non-2xx HTTP response
     */
    public function get(string $url, int $timeout = 0, bool $async = false): bool;
}
