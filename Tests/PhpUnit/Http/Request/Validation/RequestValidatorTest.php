<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Validation;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Validation\RequestValidator;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use PHPUnit\Framework\TestCase;

final class RequestValidatorTest extends TestCase
{
    public function testValidRequestHasNoErrors(): void
    {
        $this->assertSame([], new RequestValidator()->validate($this->makeRequest('Rex')));
    }

    public function testMissingRequiredPropertyIsReported(): void
    {
        $errors = new RequestValidator()->validate($this->makeRequest(null));

        $this->assertCount(1, $errors);
        $this->assertSame('name', $errors[0]->getParameter());
        $this->assertSame('field_is_required', $errors[0]->getErrorKey());
    }

    public function testErrorsOfOneRequestDoNotReachTheNext(): void
    {
        $validator = new RequestValidator();

        $this->assertCount(1, $validator->validate($this->makeRequest(null)));
        $this->assertSame([], $validator->validate($this->makeRequest('Rex')));
    }

    private function makeRequest(?string $name): ApivalkRequestInterface
    {
        $documentation = new ApivalkRequestDocumentation();
        $documentation->addBodyProperty(new StringProperty('name')->setIsRequired(true));

        $body = new ParameterBag();
        if ($name !== null) {
            $body->set(new Parameter('name', $name, $name));
        }

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getRuntimeDocumentation')->willReturn($documentation);
        $request->method('body')->willReturn($body);
        $request->method('query')->willReturn(new ParameterBag());
        $request->method('path')->willReturn(new ParameterBag());
        $request->method('file')->willReturn(new FileBag());
        $request->method('filtering')->willReturn(new FilterBag());
        $request->method('sorting')->willReturn(new SortBag());

        return $request;
    }
}
