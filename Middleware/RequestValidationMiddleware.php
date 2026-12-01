<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use apivalk\apivalk\Http\ApivalkContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use apivalk\apivalk\Http\i18n\ValidationMessageTranslatorInterface;
use apivalk\apivalk\Http\Request\Validation\RequestValidator;
use apivalk\apivalk\Http\Response\BadValidationApivalkResponse;

/**
 * Answers 422 with every validation error of the request, or hands the request on. The checks themselves
 * live in RequestValidator.
 */
final readonly class RequestValidationMiddleware implements MiddlewareInterface
{
    private RequestValidator $validator;

    public function __construct(?ValidationMessageTranslatorInterface $translator = null)
    {
        $this->validator = new RequestValidator($translator);
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = ApivalkContext::fromRequest($request);
        $errors = $this->validator->validate($context->getRequest());

        return $errors === []
            ? $handler->handle($request)
            : $context->respond(new BadValidationApivalkResponse($errors));
    }
}
