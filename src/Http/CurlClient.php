<?php

declare(strict_types=1);

namespace UptimeMe\Http;

use UptimeMe\Config\ClientConfig;
use UptimeMe\Exceptions\ApiException;
use UptimeMe\Exceptions\NetworkException;

final class CurlClient implements HttpClientInterface
{
    public function __construct(
        private readonly ClientConfig $config,
    ) {}

    public function get(string $url, int $timeout = 0, bool $async = false): bool
    {
        if (!function_exists('curl_init')) {
            throw new NetworkException('cURL extension is not available.');
        }

        $ch = curl_init();

        if ($ch === false) {
            throw new NetworkException('Failed to initialize cURL handle.');
        }

        $effectiveTimeout = $timeout > 0 ? $timeout : $this->config->getTimeout();

        $options = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_USERAGENT      => $this->config->getUserAgent(),
            CURLOPT_SSL_VERIFYPEER => $this->config->isSslVerify(),
            CURLOPT_SSL_VERIFYHOST => $this->config->isSslVerify() ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Connection: close',
            ],
        ];

        if ($async) {
            // Fire-and-forget: connect and send, don't wait for body
            $options[CURLOPT_TIMEOUT_MS]         = 1500;
            $options[CURLOPT_CONNECTTIMEOUT_MS]  = 1000;
        } else {
            $options[CURLOPT_TIMEOUT]        = $effectiveTimeout;
            $options[CURLOPT_CONNECTTIMEOUT] = (int) ceil($effectiveTimeout / 2);
        }

        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $error    = curl_error($ch);
        $status   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($async) {
            // In async mode we accept connection-closed errors as success
            if ($errno !== 0 && $errno !== CURLE_OPERATION_TIMEDOUT) {
                throw new NetworkException(sprintf('cURL error (%d): %s', $errno, $error));
            }

            return true;
        }

        if ($response === false) {
            throw new NetworkException(sprintf('cURL error (%d): %s', $errno, $error));
        }

        if ($status < 200 || $status >= 300) {
            throw new ApiException(
                sprintf('Unexpected HTTP status code: %d for URL: %s', $status, $url),
                $status,
            );
        }

        return true;
    }
}
