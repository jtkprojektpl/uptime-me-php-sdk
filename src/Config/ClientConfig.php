<?php

declare(strict_types=1);

namespace UptimeMe\Config;

final class ClientConfig
{
    public const DEFAULT_BASE_URL = 'https://uptime-me.jtkprojekt.pl';
    public const DEFAULT_TIMEOUT = 10;
    public const DEFAULT_USER_AGENT = 'UptimeMe-PHP-SDK/1.0';

    public function __construct(
        private readonly string $baseUrl = self::DEFAULT_BASE_URL,
        private readonly int $timeout = self::DEFAULT_TIMEOUT,
        private readonly bool $sslVerify = true,
        private readonly string $userAgent = self::DEFAULT_USER_AGENT,
    ) {
        if ($this->timeout < 1) {
            throw new \InvalidArgumentException('Timeout must be at least 1 second.');
        }
    }

    public static function create(
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeout = self::DEFAULT_TIMEOUT,
        bool $sslVerify = true,
        string $userAgent = self::DEFAULT_USER_AGENT,
    ): self {
        return new self($baseUrl, $timeout, $sslVerify, $userAgent);
    }

    public function withBaseUrl(string $baseUrl): self
    {
        return new self($baseUrl, $this->timeout, $this->sslVerify, $this->userAgent);
    }

    public function withTimeout(int $timeout): self
    {
        return new self($this->baseUrl, $timeout, $this->sslVerify, $this->userAgent);
    }

    public function withSslVerify(bool $sslVerify): self
    {
        return new self($this->baseUrl, $this->timeout, $sslVerify, $this->userAgent);
    }

    public function getBaseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function isSslVerify(): bool
    {
        return $this->sslVerify;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }
}
