<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Security\Authenticator;

use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Cache\FilesystemCache;
use apivalk\apivalk\Security\Authenticator\JwtAuthenticator;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class JwtAuthenticatorTest extends TestCase
{
    private const string JWK_SET_URL = 'https://example.com/jwks.json';
    private const string ISSUER = 'https://example.com/';
    private const string AUDIENCE = 'my-api';
    private const string SIGNING_KEY_ID = 'test-key';
    private const string SIGNING_SECRET = 'a-test-signing-secret-of-32-byte';

    /** @var list<string> */
    private array $jwksFiles = [];

    /** @var list<string> */
    private array $cacheDirs = [];

    public function testGetKeysUsesCache(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $jwks = [
            'keys' => [
                [
                    'kty' => 'RSA',
                    'n' => '...',
                    'alg' => 'RS256',
                    'e' => 'AQAB',
                    'kid' => '1'
                ]
            ]
        ];
        $cacheItem = new CacheItem('jwks_' . md5(self::JWK_SET_URL), $jwks);

        $cache->expects($this->once())
            ->method('get')
            ->willReturn($cacheItem);

        $authenticator = new JwtAuthenticator(self::JWK_SET_URL, $cache, self::ISSUER, self::AUDIENCE);

        // We use reflection to call private getJwksKeys
        $reflection = new \ReflectionClass(JwtAuthenticator::class);
        $method = $reflection->getMethod('getJwksKeys');

        $keys = $method->invoke($authenticator);

        $this->assertIsArray($keys);
        $this->assertArrayHasKey('1', $keys);
        $this->assertInstanceOf(Key::class, $keys['1']);
    }

    public function testTokenMissingIssAndAudIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'sub' => 'attacker',
                'scope' => 'admin:everything'
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenMissingAudIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'sub' => 'user-123'
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenWithMatchingIssAndAudIsAccepted(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame('user-123', $identity->getSub());
    }

    public function testUnconfiguredIssuerAndAudienceAreNotEnforced(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey('', '');

        $token = $this->signWithTrustedKey(['sub' => 'user-123']);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $authenticator->authenticate($token));
    }

    public function testTokenWithForeignIssuerIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => 'https://attacker.example/',
                'aud' => self::AUDIENCE,
                'sub' => 'user-123'
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenWithForeignAudienceIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => 'other-api',
                'sub' => 'user-123'
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenWithAudienceListWithoutTheExpectedAudienceIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => ['other-api', 'third-api'],
                'sub' => 'user-123'
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenSignedWithAnUntrustedSecretIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->sign(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123'
            ],
            'an-attacker-signing-secret-32-by',
            self::SIGNING_KEY_ID
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenWithUnknownKeyIdIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->sign(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123'
            ],
            self::SIGNING_SECRET,
            'unknown-key'
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testExpiredTokenIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123',
                'exp' => time() - 60
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testTokenThatIsNotYetValidIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123',
                'nbf' => time() + 600
            ]
        );

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testMalformedTokenIsRejected(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $this->assertNull($authenticator->authenticate('not-a-jwt'));
    }

    public function testClaimsOfAnAcceptedTokenArePropagatedToTheIdentity(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123',
                'username' => 'jane',
                'email' => 'jane@example.com',
                'scope' => 'read write',
                'permissions' => ['user:read', 'user:write']
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertTrue($identity->isAuthenticated());
        $this->assertSame('jane', $identity->getUsername());
        $this->assertSame('jane@example.com', $identity->getEmail());
        $this->assertSame('user-123', $identity->getSub());
        $this->assertSame([self::AUDIENCE], $identity->getAud());
        $this->assertSame(['read', 'write'], $identity->getScopes());
        $this->assertSame(['user:read', 'user:write'], $identity->getPermissions());
    }

    public function testScopesAndPermissionsAreReadFromTheAlternativeClaims(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'scp' => ['read', 'write read'],
                'roles' => 'admin support'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame(['read', 'write'], $identity->getScopes());
        $this->assertSame(['admin', 'support'], $identity->getPermissions());
    }

    public function testTokenWithoutScopeAndPermissionClaimsYieldsAnIdentityWithoutGrants(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => self::AUDIENCE,
                'sub' => 'user-123'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame([], $identity->getScopes());
        $this->assertSame([], $identity->getPermissions());
    }

    public function testAudClaimIsPropagatedEvenWhenTheAudienceCheckIsDisabled(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, '');

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => 'some-other-api',
                'sub' => 'user-123'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame(['some-other-api'], $identity->getAud());
    }

    public function testTokenWithAudienceListContainingTheExpectedAudienceIsAccepted(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, self::AUDIENCE);

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'aud' => ['other-api', self::AUDIENCE],
                'sub' => 'user-123'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame(['other-api', self::AUDIENCE], $identity->getAud());
        $this->assertTrue($identity->isAnyAudGranted([self::AUDIENCE]));
        $this->assertFalse($identity->isAnyAudGranted(['third-api']));
    }

    public function testIdentityOfATokenWithoutAudClaimCarriesNoAudience(): void
    {
        $authenticator = $this->authenticatorWithTrustedKey(self::ISSUER, '');

        $token = $this->signWithTrustedKey(
            [
                'iss' => self::ISSUER,
                'sub' => 'user-123'
            ]
        );

        $identity = $authenticator->authenticate($token);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $identity);
        $this->assertSame([], $identity->getAud());
    }

    private function authenticatorWithTrustedKey(string $issuer, string $audience): JwtAuthenticator
    {
        $authenticator = new JwtAuthenticator(self::JWK_SET_URL, null, $issuer, $audience);

        $keys = new \ReflectionProperty(JwtAuthenticator::class, 'keys');
        $keys->setValue($authenticator, [self::SIGNING_KEY_ID => new Key(self::SIGNING_SECRET, 'HS256')]);
        new \ReflectionProperty(JwtAuthenticator::class, 'keysExpireAt')->setValue($authenticator, PHP_INT_MAX);

        return $authenticator;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function signWithTrustedKey(array $payload): string
    {
        return $this->sign($payload, self::SIGNING_SECRET, self::SIGNING_KEY_ID);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function sign(array $payload, string $secret, string $keyId): string
    {
        return JWT::encode($payload, $secret, 'HS256', $keyId);
    }

    /**
     * A worker keeps the authenticator alive for its whole lifetime, so a memoised key set that
     * never expired kept serving keys the identity provider had long rotated out.
     */
    public function testExpiredKeySetIsFetchedAgain(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $authenticator = new JwtAuthenticator($jwksFile, null, self::ISSUER, '');

        $this->assertInstanceOf(AbstractAuthIdentity::class, $authenticator->authenticate($this->signForRotation('key-a', 'a-secret-for-key-a-of-32-bytes!!')));

        $this->writeJwks(['key-b' => 'a-secret-for-key-b-of-32-bytes!!'], $jwksFile);
        new \ReflectionProperty(JwtAuthenticator::class, 'keysExpireAt')->setValue($authenticator, time() - 1);
        // a fresh key set, so only the expiry can cause the second download
        new \ReflectionProperty(JwtAuthenticator::class, 'keysFetchedAt')->setValue($authenticator, time());

        $this->assertInstanceOf(AbstractAuthIdentity::class, $authenticator->authenticate($this->signForRotation('key-b', 'a-secret-for-key-b-of-32-bytes!!')));
    }

    public function testUnknownKeyIdRefetchesTheKeySetBeforeItExpires(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $authenticator = new JwtAuthenticator($jwksFile, null, self::ISSUER, '');
        $this->assertInstanceOf(AbstractAuthIdentity::class, $authenticator->authenticate($this->signForRotation('key-a', 'a-secret-for-key-a-of-32-bytes!!')));

        $this->writeJwks(
            ['key-a' => 'a-secret-for-key-a-of-32-bytes!!', 'key-b' => 'a-secret-for-key-b-of-32-bytes!!'],
            $jwksFile
        );
        new \ReflectionProperty(JwtAuthenticator::class, 'keysFetchedAt')->setValue($authenticator, time() - 60);

        $this->assertInstanceOf(AbstractAuthIdentity::class, $authenticator->authenticate($this->signForRotation('key-b', 'a-secret-for-key-b-of-32-bytes!!')));
    }

    public function testUnknownKeyIdsRefetchAtMostOncePerInterval(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $authenticator = new JwtAuthenticator($jwksFile, null, self::ISSUER, '');

        $this->assertNull($authenticator->authenticate($this->signForRotation('key-x', 'a-secret-for-key-x-of-32-bytes!!')));

        $this->writeJwks(['key-c' => 'a-secret-for-key-c-of-32-bytes!!'], $jwksFile);

        $this->assertNull($authenticator->authenticate($this->signForRotation('key-c', 'a-secret-for-key-c-of-32-bytes!!')));
    }

    /**
     * Under FPM every request builds its own authenticator. The age of the cached key set, not the object,
     * decides whether an unknown key id may trigger a download.
     */
    public function testAFreshAuthenticatorDoesNotRefetchAKeySetTheCacheJustGot(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $cache = new FilesystemCache($this->cacheDir());
        $firstRequest = new JwtAuthenticator($jwksFile, $cache, self::ISSUER, '');
        $tokenA = $this->signForRotation('key-a', 'a-secret-for-key-a-of-32-bytes!!');
        $this->assertInstanceOf(AbstractAuthIdentity::class, $firstRequest->authenticate($tokenA));

        $this->writeJwks(['key-c' => 'a-secret-for-key-c-of-32-bytes!!'], $jwksFile);
        $secondRequest = new JwtAuthenticator($jwksFile, $cache, self::ISSUER, '');

        $tokenC = $this->signForRotation('key-c', 'a-secret-for-key-c-of-32-bytes!!');

        $this->assertNull($secondRequest->authenticate($tokenC));
    }

    public function testAKeySetThatCannotBeLoadedIsLoggedAndRejectsTheToken(): void
    {
        $emptyJwksFile = $this->writeJwks([]);
        file_put_contents($emptyJwksFile, '');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringStartsWith(\sprintf('JWKS from %s could not be loaded: ', $emptyJwksFile)));

        $authenticator = new JwtAuthenticator($emptyJwksFile, null, self::ISSUER, '', $logger);

        $token = $this->signForRotation('key-a', 'a-secret-for-key-a-of-32-bytes!!');

        $this->assertNull($authenticator->authenticate($token));
    }

    /** While the identity provider is down, made-up key ids must not turn every request into a download attempt. */
    public function testAFailingRefetchIsAttemptedOnceAMinuteAcrossProcesses(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $cache = new FilesystemCache($this->cacheDir());
        $staleKeySet = json_decode((string)file_get_contents($jwksFile), true);
        $cache->set(new CacheItem('jwks_' . md5($jwksFile), $staleKeySet, 3600, new \DateTimeImmutable('-2 minutes')));
        file_put_contents($jwksFile, '');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        foreach (['key-x', 'key-y', 'key-z'] as $madeUpKeyId) {
            // one authenticator per request, as under FPM
            $authenticator = new JwtAuthenticator($jwksFile, $cache, self::ISSUER, '', $logger);
            $token = $this->signForRotation($madeUpKeyId, 'a-secret-for-key-x-of-32-bytes!!');

            $this->assertNull($authenticator->authenticate($token));
        }
    }

    /** The marker is an atomic counter: of a burst of concurrent requests, only the one that counts 1 downloads. */
    public function testAnotherProcessThatAlreadyCountedTheAttemptMeansNoDownload(): void
    {
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);
        $staleKeySet = json_decode((string)file_get_contents($jwksFile), true);
        $cache = $this->createMock(CacheInterface::class);
        $staleItem = new CacheItem('jwks', $staleKeySet, 3600, new \DateTimeImmutable('-2 minutes'));
        $cache->method('get')->willReturn($staleItem);
        $cache->expects($this->once())->method('increment')->willReturn(new CacheItem('marker', 2, 60));
        $cache->expects($this->never())->method('set');
        // the file now has key-x; a download would accept the token
        $this->writeJwks(['key-x' => 'a-secret-for-key-x-of-32-bytes!!'], $jwksFile);

        $authenticator = new JwtAuthenticator($jwksFile, $cache, self::ISSUER, '');
        $token = $this->signForRotation('key-x', 'a-secret-for-key-x-of-32-bytes!!');

        $this->assertNull($authenticator->authenticate($token));
    }

    public function testAnInvalidTokenIsNotLogged(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('warning');
        $jwksFile = $this->writeJwks(['key-a' => 'a-secret-for-key-a-of-32-bytes!!']);

        $authenticator = new JwtAuthenticator($jwksFile, null, self::ISSUER, '', $logger);

        $forgedToken = $this->signForRotation('key-a', 'not-the-secret-of-key-a-32-bytes');

        $this->assertNull($authenticator->authenticate($forgedToken));
    }

    private function cacheDir(): string
    {
        $directory = sys_get_temp_dir() . '/apivalk-jwks-' . bin2hex(random_bytes(4));
        $this->cacheDirs[] = $directory;

        return $directory;
    }

    /**
     * @param array<string, string> $secretsByKeyId
     */
    private function writeJwks(array $secretsByKeyId, ?string $file = null): string
    {
        $file ??= tempnam(sys_get_temp_dir(), 'jwks');
        $this->jwksFiles[] = $file;

        $keys = [];
        foreach ($secretsByKeyId as $keyId => $secret) {
            $keys[] = ['kty' => 'oct', 'alg' => 'HS256', 'kid' => $keyId, 'k' => JWT::urlsafeB64Encode($secret)];
        }

        file_put_contents($file, json_encode(['keys' => $keys], JSON_THROW_ON_ERROR));

        return $file;
    }

    private function signForRotation(string $keyId, string $secret): string
    {
        return $this->sign(['iss' => self::ISSUER, 'sub' => 'user-123'], $secret, $keyId);
    }

    protected function tearDown(): void
    {
        foreach (array_unique($this->jwksFiles) as $file) {
            @unlink($file);
        }

        foreach ($this->cacheDirs as $directory) {
            array_map(unlink(...), glob($directory . '/*') ?: []);
            @rmdir($directory);
        }
        parent::tearDown();
    }
}
