<?php

declare(strict_types=1);

namespace UptimeMe\Tests\Http;

use PHPUnit\Framework\TestCase;
use UptimeMe\Config\ClientConfig;
use UptimeMe\Exceptions\NetworkException;
use UptimeMe\Http\CurlClient;

final class CurlClientTest extends TestCase
{
    public function testThrowsNetworkExceptionOnInvalidUrl(): void
    {
        $this->expectException(NetworkException::class);

        $config = ClientConfig::create(timeout: 3);
        $client = new CurlClient($config);

        // An invalid/unreachable URL should trigger a network error
        $client->get('http://127.0.0.1:1/no-such-endpoint', timeout: 1);
    }

    public function testAsyncReturnsTrueWithoutWaiting(): void
    {
        $config = ClientConfig::create(timeout: 3);
        $client = new CurlClient($config);

        // Even if the endpoint doesn't respond, async mode returns true immediately
        $start  = microtime(true);
        $result = $client->get('https://uptime-me.jtkprojekt.pl/api/heartbeat/test', async: true);
        $elapsed = microtime(true) - $start;

        $this->assertTrue($result);
        // Should return in well under the default timeout
        $this->assertLessThan(5.0, $elapsed);
    }
}
