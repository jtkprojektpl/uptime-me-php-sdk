<?php

declare(strict_types=1);

namespace UptimeMe\Tests;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use UptimeMe\Client;
use UptimeMe\Config\ClientConfig;
use UptimeMe\Exceptions\ApiException;
use UptimeMe\Exceptions\InvalidTokenException;
use UptimeMe\Exceptions\NetworkException;
use UptimeMe\Http\HttpClientInterface;

final class ClientTest extends TestCase
{
    private HttpClientInterface&MockObject $httpMock;
    private Client $client;

    protected function setUp(): void
    {
        $this->httpMock = $this->createMock(HttpClientInterface::class);
        $this->client   = new Client(httpClient: $this->httpMock);
    }

    // -------------------------------------------------------------------------
    // heartbeat()
    // -------------------------------------------------------------------------

    public function testHeartbeatSuccess(): void
    {
        $this->httpMock
            ->expects($this->once())
            ->method('get')
            ->with(
                'https://uptime-me.jtkprojekt.pl/api/heartbeat/3116e97abeb2e80fe0a1f4c809841b33',
                0,
                false,
            )
            ->willReturn(true);

        $result = $this->client->heartbeat('3116e97abeb2e80fe0a1f4c809841b33');

        $this->assertTrue($result);
    }

    public function testHeartbeatBuildsCorrectUrl(): void
    {
        $capturedUrl = '';

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url) use (&$capturedUrl): bool {
                $capturedUrl = $url;
                return true;
            });

        $this->client->heartbeat('mytoken123');

        $this->assertSame(
            'https://uptime-me.jtkprojekt.pl/api/heartbeat/mytoken123',
            $capturedUrl,
        );
    }

    public function testHeartbeatPassesCustomTimeout(): void
    {
        $capturedTimeout = 0;

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url, int $timeout) use (&$capturedTimeout): bool {
                $capturedTimeout = $timeout;
                return true;
            });

        $this->client->heartbeat('mytoken123', timeout: 30);

        $this->assertSame(30, $capturedTimeout);
    }

    public function testHeartbeatPassesAsyncFlag(): void
    {
        $capturedAsync = false;

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url, int $timeout, bool $async) use (&$capturedAsync): bool {
                $capturedAsync = $async;
                return true;
            });

        $this->client->heartbeat('mytoken123', async: true);

        $this->assertTrue($capturedAsync);
    }

    // -------------------------------------------------------------------------
    // Token validation
    // -------------------------------------------------------------------------

    public function testHeartbeatThrowsOnEmptyToken(): void
    {
        $this->expectException(InvalidTokenException::class);
        $this->expectExceptionMessageMatches('/Invalid heartbeat token/');

        $this->client->heartbeat('');
    }

    public function testHeartbeatThrowsOnTokenWithSpaces(): void
    {
        $this->expectException(InvalidTokenException::class);

        $this->client->heartbeat('invalid token with spaces');
    }

    public function testHeartbeatThrowsOnTokenWithSpecialChars(): void
    {
        $this->expectException(InvalidTokenException::class);

        $this->client->heartbeat('bad!token@here');
    }

    public function testHeartbeatAcceptsAlphanumericToken(): void
    {
        $this->httpMock->method('get')->willReturn(true);

        $this->assertTrue($this->client->heartbeat('abc123XYZ'));
    }

    public function testHeartbeatAcceptsTokenWithDashesAndUnderscores(): void
    {
        $this->httpMock->method('get')->willReturn(true);

        $this->assertTrue($this->client->heartbeat('my-token_value'));
    }

    // -------------------------------------------------------------------------
    // Exception propagation
    // -------------------------------------------------------------------------

    public function testHeartbeatPropagatesNetworkException(): void
    {
        $this->httpMock
            ->method('get')
            ->willThrowException(new NetworkException('Connection refused'));

        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('Connection refused');

        $this->client->heartbeat('validtoken');
    }

    public function testHeartbeatPropagatesApiException(): void
    {
        $this->httpMock
            ->method('get')
            ->willThrowException(new ApiException('Unexpected HTTP status code: 404', 404));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('404');

        $this->client->heartbeat('validtoken');
    }

    public function testApiExceptionExposesStatusCode(): void
    {
        $exception = new ApiException('Server error', 500);

        $this->assertSame(500, $exception->getStatusCode());
    }

    // -------------------------------------------------------------------------
    // batch()
    // -------------------------------------------------------------------------

    public function testBatchReturnsResultsKeyedByToken(): void
    {
        $this->httpMock->method('get')->willReturn(true);

        $results = $this->client->batch(['token1', 'token2', 'token3']);

        $this->assertArrayHasKey('token1', $results);
        $this->assertArrayHasKey('token2', $results);
        $this->assertArrayHasKey('token3', $results);
        $this->assertTrue($results['token1']);
        $this->assertTrue($results['token2']);
        $this->assertTrue($results['token3']);
    }

    public function testBatchContinuesAfterIndividualFailure(): void
    {
        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url): bool {
                if (str_contains($url, 'badtoken')) {
                    throw new NetworkException('timeout');
                }
                return true;
            });

        $results = $this->client->batch(['goodtoken', 'badtoken', 'anothertoken']);

        $this->assertTrue($results['goodtoken']);
        $this->assertInstanceOf(NetworkException::class, $results['badtoken']);
        $this->assertTrue($results['anothertoken']);
    }

    public function testBatchStoresExceptionForInvalidToken(): void
    {
        $results = $this->client->batch(['valid-token', 'bad token!']);

        $this->assertInstanceOf(\Throwable::class, $results['bad token!']);
        $this->assertInstanceOf(InvalidTokenException::class, $results['bad token!']);
    }

    public function testBatchWithEmptyArrayReturnsEmptyArray(): void
    {
        $results = $this->client->batch([]);

        $this->assertSame([], $results);
    }

    public function testBatchPassesTimeoutToEachRequest(): void
    {
        $timeouts = [];

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url, int $timeout) use (&$timeouts): bool {
                $timeouts[] = $timeout;
                return true;
            });

        $this->client->batch(['t1', 't2'], timeout: 15);

        $this->assertSame([15, 15], $timeouts);
    }

    // -------------------------------------------------------------------------
    // Configuration
    // -------------------------------------------------------------------------

    public function testClientUsesCustomBaseUrl(): void
    {
        $capturedUrl = '';

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url) use (&$capturedUrl): bool {
                $capturedUrl = $url;
                return true;
            });

        $client = new Client(
            baseUrl: 'https://staging.example.com',
            httpClient: $this->httpMock,
        );

        $client->heartbeat('mytoken');

        $this->assertStringStartsWith('https://staging.example.com', $capturedUrl);
    }

    public function testClientStripsTrailingSlashFromBaseUrl(): void
    {
        $capturedUrl = '';

        $this->httpMock
            ->method('get')
            ->willReturnCallback(function (string $url) use (&$capturedUrl): bool {
                $capturedUrl = $url;
                return true;
            });

        $client = new Client(
            baseUrl: 'https://uptime-me.jtkprojekt.pl/',
            httpClient: $this->httpMock,
        );

        $client->heartbeat('mytoken');

        $this->assertStringNotContainsString('//api', $capturedUrl);
    }

    public function testGetConfigReturnsClientConfig(): void
    {
        $this->assertInstanceOf(ClientConfig::class, $this->client->getConfig());
    }

    public function testClientAcceptsExplicitConfig(): void
    {
        $config = ClientConfig::create(baseUrl: 'https://custom.example.com', timeout: 30);
        $client = new Client(config: $config, httpClient: $this->httpMock);

        $this->assertSame('https://custom.example.com', $client->getConfig()->getBaseUrl());
        $this->assertSame(30, $client->getConfig()->getTimeout());
    }
}
