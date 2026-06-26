<?php

declare(strict_types=1);

namespace UptimeMe\Tests;

use PHPUnit\Framework\TestCase;
use UptimeMe\Config\ClientConfig;

final class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = new ClientConfig();

        $this->assertSame('https://uptime-me.jtkprojekt.pl', $config->getBaseUrl());
        $this->assertSame(10, $config->getTimeout());
        $this->assertTrue($config->isSslVerify());
        $this->assertSame('UptimeMe-PHP-SDK/1.0', $config->getUserAgent());
    }

    public function testStripsTrailingSlash(): void
    {
        $config = new ClientConfig(baseUrl: 'https://example.com/');

        $this->assertSame('https://example.com', $config->getBaseUrl());
    }

    public function testThrowsOnInvalidTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ClientConfig(timeout: 0);
    }

    public function testWithBaseUrlIsImmutable(): void
    {
        $original = new ClientConfig();
        $modified = $original->withBaseUrl('https://other.example.com');

        $this->assertNotSame($original, $modified);
        $this->assertSame('https://uptime-me.jtkprojekt.pl', $original->getBaseUrl());
        $this->assertSame('https://other.example.com', $modified->getBaseUrl());
    }

    public function testWithTimeoutIsImmutable(): void
    {
        $original = new ClientConfig();
        $modified = $original->withTimeout(30);

        $this->assertNotSame($original, $modified);
        $this->assertSame(10, $original->getTimeout());
        $this->assertSame(30, $modified->getTimeout());
    }

    public function testWithSslVerifyIsImmutable(): void
    {
        $original = new ClientConfig();
        $modified = $original->withSslVerify(false);

        $this->assertNotSame($original, $modified);
        $this->assertTrue($original->isSslVerify());
        $this->assertFalse($modified->isSslVerify());
    }

    public function testStaticCreateFactory(): void
    {
        $config = ClientConfig::create(
            baseUrl: 'https://custom.example.com',
            timeout: 20,
            sslVerify: false,
        );

        $this->assertSame('https://custom.example.com', $config->getBaseUrl());
        $this->assertSame(20, $config->getTimeout());
        $this->assertFalse($config->isSslVerify());
    }
}
