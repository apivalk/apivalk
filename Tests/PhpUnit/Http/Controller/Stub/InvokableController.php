<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Controller\Stub;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Router\Route\Route;

/**
 * Concrete controller to mock where a test needs __invoke() expectations. PHPUnit 12 removed
 * addMethods() and getMockForAbstractClass(), so the method has to exist on a real class.
 */
class InvokableController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return new Route('/', HttpMethodEnum::Get);
    }

    public function __invoke(ApivalkRequestInterface $request): AbstractApivalkResponse
    {
        return new NotFoundApivalkResponse();
    }
}
