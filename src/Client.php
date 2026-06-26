<?php

declare(strict_types=1);

namespace UptimeMe;

use UptimeMe\Config\ClientConfig;
use UptimeMe\Exceptions\InvalidTokenException;
use UptimeMe\Http\CurlClient;
use UptimeMe\Http\HttpClientInterface;

final class Client
{
    private readonly HttpClientInterface $http;
    private readonly ClientConfig $config;

    public function __construct(
        string $baseUrl = ClientConfig::DEFAULT_BASE_URL,
        int $timeout = ClientConfig::DEFAULT_TIMEOUT,
        bool $sslVerify = true,
        ?ClientConfig $config = null,
        ?HttpClientInterface $httpClient = null,
    ) {
        $this->config = $config ?? ClientConfig::create(
            baseUrl: $baseUrl,
            timeout: $timeout,
            sslVerify: $sslVerify,
        );

        $this->http = $httpClient ?? new CurlClient($this->config);
    }

    /**
     * Send a heartbeat ping for the given monitor token.
     *
     * @throws InvalidTokenException if the token format is invalid
     * @throws \UptimeMe\Exceptions\NetworkException on connection failure
     * @throws \UptimeMe\Exceptions\ApiException on non-2xx response
     */
    public function heartbeat(string $token, int $timeout = 0, bool $async = false): bool
    {
        $this->validateToken($token);

        $url = sprintf('%s/api/heartbeat/%s', $this->config->getBaseUrl(), $token);

        return $this->http->get($url, $timeout, $async);
    }

    /**
     * Send heartbeat pings for multiple tokens.
     *
     * Results are keyed by token. On individual failure the exception is caught
     * and stored as the value so the batch continues.
     *
     * @param  string[] $tokens
     * @return array<string, bool|\Throwable>
     */
    public function batch(array $tokens, int $timeout = 0): array
    {
        $results = [];

        foreach ($tokens as $token) {
            try {
                $results[$token] = $this->heartbeat($token, $timeout);
            } catch (\Throwable $e) {
                $results[$token] = $e;
            }
        }

        return $results;
    }

    /**
     * Return the resolved configuration used by this client instance.
     */
    public function getConfig(): ClientConfig
    {
        return $this->config;
    }

    private function validateToken(string $token): void
    {
        if ($token === '' || !preg_match('/^[a-zA-Z0-9_\-]+$/', $token)) {
            throw new InvalidTokenException($token);
        }
    }
}
