<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit;

use apivalk\apivalk\ApivalkExceptionHandler;
use apivalk\apivalk\Http\Response\InternalServerErrorApivalkResponse;
use PHPUnit\Framework\TestCase;

final class ApivalkExceptionHandlerTest extends TestCase
{
    public function testHandleAnswersWithA500ThatRevealsNothing(): void
    {
        $response = ApivalkExceptionHandler::handle(new \Exception('secret detail'));

        $this->assertInstanceOf(InternalServerErrorApivalkResponse::class, $response);
        $this->assertSame(
            [
                'error' => [
                    'key' => 'internal_server_error',
                    'message' => "We've run into an unknown error, please try again later.",
                ],
            ],
            $response->toArray()
        );
    }
}
