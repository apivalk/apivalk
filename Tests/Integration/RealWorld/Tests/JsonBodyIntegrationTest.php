<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Integration\RealWorld\Bootstrap\RequestTrait;

/**
 * Requests whose body arrives as raw JSON, the way API clients send it. The create endpoint answers with fixed
 * demo data, so decoding is proven by what validation reports, not by the echoed body.
 */
final class JsonBodyIntegrationTest extends TestCase
{
    use RequestTrait;

    private const array VALID_CUSTOMER = [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john@example.com',
        'status' => 'active',
    ];

    #[DataProvider('contentTypes')]
    public function testACompleteJsonBodyIsAccepted(?string $contentType): void
    {
        $response = $this->makeJsonRequest('POST', '/v1/api/customers', self::VALID_CUSTOMER, 'admin-token', $contentType);

        $this->assertSame(201, $response->getStatusCode());
    }

    #[DataProvider('contentTypes')]
    public function testOnlyTheFieldMissingFromTheJsonBodyIsReported(?string $contentType): void
    {
        $body = self::VALID_CUSTOMER;
        unset($body['first_name']);

        $response = $this->makeJsonRequest('POST', '/v1/api/customers', $body, 'admin-token', $contentType);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(['first_name'], array_column($this->json($response)['errors'], 'parameter'));
    }

    public function testAJsonValueIsValidatedLikeAFormValue(): void
    {
        $response = $this->makeJsonRequest(
            'POST',
            '/v1/api/customers',
            ['status' => 'bogus'] + self::VALID_CUSTOMER,
            'admin-token'
        );

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            [['parameter' => 'status', 'key' => 'value_is_not_a_valid_enum_value']],
            array_map(
                static fn(array $error): array => ['parameter' => $error['parameter'], 'key' => $error['key']],
                $this->json($response)['errors']
            )
        );
    }

    public function testABodyThatIsNotJsonCountsAsEmpty(): void
    {
        $response = $this->makeJsonRequest('POST', '/v1/api/customers', '{"first_name": "John",', 'admin-token');

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            ['first_name', 'last_name', 'email', 'status'],
            array_column($this->json($response)['errors'], 'parameter')
        );
    }

    public function testAQueryRequestReadsItsFiltersFromTheJsonBody(): void
    {
        $response = $this->makeJsonRequest('QUERY', '/v1/api/customers', ['status' => ['eq' => 'active']], 'admin-token');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['active'], array_values(array_unique(array_column($this->json($response)['data'], 'status'))));
    }

    /** @return \Iterator<string, array{string|null}> */
    public static function contentTypes(): \Iterator
    {
        yield 'application/json' => ['application/json'];
        yield 'no Content-Type' => [null];
    }
}
