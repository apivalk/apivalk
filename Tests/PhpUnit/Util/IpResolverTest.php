<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Util;

use apivalk\apivalk\Util\IpResolver;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpResolverTest extends TestCase
{
    public function testGetClientIpFromCloudflare(): void
    {
        $this->assertSame('1.1.1.1', new IpResolver()->resolve($this->request(['CF-Connecting-IP' => '1.1.1.1'])));
    }

    public function testGetClientIpFromXForwardedFor(): void
    {
        $this->assertSame('1.1.1.1', new IpResolver()->resolve($this->request(['X-Forwarded-For' => '1.1.1.1, 8.8.8.8'])));
    }

    public function testGetClientIpFromXRealIp(): void
    {
        $this->assertSame('1.1.1.1', new IpResolver()->resolve($this->request(['X-Real-IP' => '1.1.1.1'])));
    }

    public function testGetClientIpFromRemoteAddr(): void
    {
        $this->assertSame('1.1.1.1', new IpResolver()->resolve($this->request([], ['REMOTE_ADDR' => '1.1.1.1'])));
    }

    public function testGetClientIpIgnoresPrivateIps(): void
    {
        $this->assertSame(
            '1.1.1.1',
            new IpResolver()->resolve($this->request(['X-Forwarded-For' => '192.168.1.1, 1.1.1.1']))
        );
    }

    public function testGetClientIpReturnsNullIfNoPublicIp(): void
    {
        $this->assertNull(new IpResolver()->resolve($this->request([], ['REMOTE_ADDR' => '192.168.1.1'])));
    }

    public function testExtractIpsWithForSyntax(): void
    {
        $this->assertSame(
            '1.1.1.1',
            new IpResolver()->resolve($this->request(['Forwarded' => 'for=1.1.1.1;proto=https, for=2.2.2.2']))
        );
    }

    public function testRepeatedHeadersAreReadAsOneList(): void
    {
        $request = $this->request()->withHeader('X-Forwarded-For', ['10.0.0.1', '8.8.8.8']);

        $this->assertSame('8.8.8.8', new IpResolver()->resolve($request));
    }

    public function testWithTrustedProxiesAForwardingHeaderFromAnUntrustedPeerIsIgnored(): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);

        $this->assertSame(
            '203.0.113.9',
            $resolver->resolve($this->request(['X-Forwarded-For' => '1.2.3.4'], ['REMOTE_ADDR' => '203.0.113.9']))
        );
    }

    public function testWithTrustedProxiesTheChainIsReadFromRightToLeft(): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);

        // 6.6.6.6 is what the client claimed, 8.8.8.8 is what the first trusted proxy saw.
        $request = $this->request(['X-Forwarded-For' => '6.6.6.6, 8.8.8.8, 10.0.0.2'], ['REMOTE_ADDR' => '10.0.0.1']);

        $this->assertSame('8.8.8.8', $resolver->resolve($request));
    }

    public function testWithTrustedProxiesCloudflareAndOtherHeadersAreIgnored(): void
    {
        $resolver = new IpResolver(['10.0.0.1']);
        $request = $this->request(
            ['CF-Connecting-IP' => '6.6.6.6', 'X-Real-IP' => '6.6.6.6', 'X-Forwarded-For' => '8.8.8.8'],
            ['REMOTE_ADDR' => '10.0.0.1']
        );

        $this->assertSame('8.8.8.8', $resolver->resolve($request));
    }

    public function testWithTrustedProxiesAPrivateClientAddressCounts(): void
    {
        $resolver = new IpResolver(['10.0.0.1']);
        $request = $this->request(['X-Forwarded-For' => '192.168.1.20'], ['REMOTE_ADDR' => '10.0.0.1']);

        $this->assertSame('192.168.1.20', $resolver->resolve($request));
    }

    public function testWithTrustedProxiesAChainOfOnlyProxiesYieldsItsFirstEntry(): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);
        $request = $this->request(['X-Forwarded-For' => '10.1.1.1, 10.2.2.2'], ['REMOTE_ADDR' => '10.0.0.1']);

        $this->assertSame('10.1.1.1', $resolver->resolve($request));
    }

    public function testWithTrustedProxiesAMalformedEntryYieldsNoAddress(): void
    {
        $resolver = new IpResolver(['10.0.0.1']);
        $request = $this->request(['X-Forwarded-For' => '8.8.8.8, not-an-ip'], ['REMOTE_ADDR' => '10.0.0.1']);

        $this->assertNull($resolver->resolve($request));
    }

    public function testWithTrustedProxiesNoForwardingHeaderYieldsThePeer(): void
    {
        $this->assertSame(
            '10.0.0.1',
            new IpResolver(['10.0.0.1'])->resolve($this->request([], ['REMOTE_ADDR' => '10.0.0.1']))
        );
    }

    public function testIpv6RangesMatchIpv6PeersOnly(): void
    {
        $resolver = new IpResolver(['2001:db8::/32']);

        $this->assertSame(
            '8.8.8.8',
            $resolver->resolve($this->request(['X-Forwarded-For' => '8.8.8.8'], ['REMOTE_ADDR' => '2001:db8::1']))
        );
        $this->assertSame(
            '10.0.0.1',
            $resolver->resolve($this->request(['X-Forwarded-For' => '8.8.8.8'], ['REMOTE_ADDR' => '10.0.0.1']))
        );
    }

    public function testAPrefixThatIsNotAByteBoundaryIsHonoured(): void
    {
        $resolver = new IpResolver(['172.16.0.0/12']);

        $this->assertSame(
            '8.8.8.8',
            $resolver->resolve($this->request(['X-Forwarded-For' => '8.8.8.8'], ['REMOTE_ADDR' => '172.31.255.1']))
        );
        $this->assertSame(
            '172.32.0.1',
            $resolver->resolve($this->request(['X-Forwarded-For' => '8.8.8.8'], ['REMOTE_ADDR' => '172.32.0.1']))
        );
    }

    public function testAnIpv4MappedPeerMatchesAnIpv4Range(): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);

        // a dual-stack listener reports the IPv4 load balancer as ::ffff:10.0.0.1
        $request = $this->request(['X-Forwarded-For' => '8.8.8.8'], ['REMOTE_ADDR' => '::ffff:10.0.0.1']);

        $this->assertSame('8.8.8.8', $resolver->resolve($request));
    }

    public function testAnIpv4MappedClientIsReturnedAsIpv4(): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);

        $request = $this->request([], ['REMOTE_ADDR' => '::ffff:203.0.113.9']);

        $this->assertSame('203.0.113.9', $resolver->resolve($request));
    }

    /** @return \Iterator<string, array{string, string}> */
    public static function forwardedEntriesWithPort(): \Iterator
    {
        yield 'IPv4 with port' => ['203.0.113.9:51234', '203.0.113.9'];
        yield 'IPv6 in brackets with port' => ['[2001:db8::9]:443', '2001:db8::9'];
    }

    #[DataProvider('forwardedEntriesWithPort')]
    public function testAPortAProxyAppendedToTheForwardedEntryIsDropped(string $entry, string $client): void
    {
        $resolver = new IpResolver(['10.0.0.0/8']);

        $request = $this->request(['X-Forwarded-For' => $entry], ['REMOTE_ADDR' => '10.0.0.1']);

        $this->assertSame($client, $resolver->resolve($request));
    }

    #[DataProvider('invalidTrustedProxies')]
    public function testAnInvalidTrustedProxyIsRejected(string $trustedProxy): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains($trustedProxy);

        new IpResolver([$trustedProxy]);
    }

    /** @return \Iterator<string, array{string}> */
    public static function invalidTrustedProxies(): \Iterator
    {
        yield 'not an address' => ['proxy.internal'];
        yield 'prefix too long' => ['10.0.0.0/33'];
        yield 'prefix not a number' => ['10.0.0.0/x'];
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $serverParams
     */
    private function request(array $headers = [], array $serverParams = []): ServerRequest
    {
        return new ServerRequest('GET', '/', $headers, null, '1.1', $serverParams);
    }
}
