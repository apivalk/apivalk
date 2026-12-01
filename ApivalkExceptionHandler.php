<?php

declare(strict_types=1);

namespace apivalk\apivalk;

use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\InternalServerErrorApivalkResponse;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The default exception handler: a 500 that reveals nothing about the failure. Apivalk::handle() has already
 * logged the throwable when this runs.
 */
class ApivalkExceptionHandler
{
    public static function handle(\Throwable $throwable, ?ServerRequestInterface $request = null): AbstractApivalkResponse
    {
        return new InternalServerErrorApivalkResponse();
    }
}
