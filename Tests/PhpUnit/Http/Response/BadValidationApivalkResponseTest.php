<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;
use apivalk\apivalk\Documentation\Response\ValidationErrorObject;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\BadValidationApivalkResponse;

final class BadValidationApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $error = ValidationErrorObject::createByValidatorResult(
            'email',
            new ValidatorResult(false, ValidationErrorEnum::ValueDoesNotMatchPattern)
        );

        $response = new BadValidationApivalkResponse([$error]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertEquals([$error], $response->getErrors());

        $expected = [
            'errors' => [
                [
                    'parameter' => 'email',
                    'message' => 'This value does not match the required pattern.',
                    'key' => 'value_does_not_match_pattern',
                ]
            ]
        ];

        $this->assertEquals($expected, $response->toArray());
    }

    public function testGetDocumentation(): void
    {
        $doc = BadValidationApivalkResponse::getDocumentation();
        $this->assertSame('Request validation failed', $doc->getDescription());
        $this->assertCount(1, $doc->getProperties());
    }
}
