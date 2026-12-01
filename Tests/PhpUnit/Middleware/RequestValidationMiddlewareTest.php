<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use Psr\Http\Message\ServerRequestInterface;
use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use PHPUnit\Framework\MockObject\Stub;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\BinaryProperty;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\Property\ByteProperty;
use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\EnumProperty;
use apivalk\apivalk\Documentation\Property\FloatProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Documentation\Property\Validator\AbstractValidator;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\ValidationMessageTranslatorInterface;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\BadValidationApivalkResponse;
use apivalk\apivalk\Middleware\RequestValidationMiddleware;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Filter\BinaryFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use apivalk\apivalk\Router\Route\Filter\BooleanFilter;
use apivalk\apivalk\Router\Route\Filter\ByteFilter;
use apivalk\apivalk\Router\Route\Filter\DateFilter;
use apivalk\apivalk\Router\Route\Filter\DateTimeFilter;
use apivalk\apivalk\Router\Route\Filter\EnumFilter;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\FloatFilter;
use apivalk\apivalk\Router\Route\Filter\IntegerFilter;
use apivalk\apivalk\Router\Route\Filter\StringFilter;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use apivalk\apivalk\Security\AuthIdentity\GuestAuthIdentity;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class RequestValidationMiddlewareTest extends TestCase
{
    use MiddlewareTestTrait;

    public function testProcessSuccess(): void
    {
        $middleware = new RequestValidationMiddleware();

        $doc = new ApivalkRequestDocumentation();
        $prop = new class('test') extends AbstractProperty {
            public function getType(): string
            {
                return 'string';
            }

            public function getPhpType(): string
            {
                return 'string';
            }

            public function getDocumentationArray(): array
            {
                return [];
            }
        };
        $prop->setIsRequired(true);

        $doc->addQueryProperty($prop);

        $request = new class($doc) implements ApivalkRequestInterface {
            private static $d;

            public function __construct($d)
            {
                self::$d = $d;
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function populate(Route $route, ApivalkRequestDocumentation $documentation, ServerRequestInterface $serverRequest): void
            {
            }

            public function getRuntimeDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function getMethod(): HttpMethodEnum
            {
                return $this->createStub(HttpMethodEnum::class);
            }

            public function header(): ParameterBag
            {
                return new ParameterBag();
            }

            public function query(): ParameterBag
            {
                $bag = new ParameterBag();
                $bag->set(new Parameter('test', 'val', 'val'));
                return $bag;
            }

            public function body(): ParameterBag
            {
                return new ParameterBag();
            }

            public function path(): ParameterBag
            {
                return new ParameterBag();
            }

            public function file(): FileBag
            {
                return new FileBag();
            }

            public function getAuthIdentity(): GuestAuthIdentity
            {
                return new GuestAuthIdentity([]);
            }

            public function setAuthIdentity(AbstractAuthIdentity $authIdentity
            ): void {
            }

            public function getIp(): string
            {
                return '127.0.0.1';
            }

            public function getServerRequest(): ServerRequestInterface
            {
                throw new \LogicException('not used by this test');
            }

            public function setServerRequest(ServerRequestInterface $serverRequest): void
            {
            }

            public function getApivalkTraceId(): string
            {
                return 'test-trace-id';
            }

            public function setApivalkTraceId(string $apivalkTraceId): void
            {
            }

            public function setIp(?string $ip): void
            {
            }

            public function getRateLimitResult(): ?RateLimitResult
            {
                return null;
            }

            public function setRateLimitResult(RateLimitResult $rateLimitResult): void
            {
            }

            public function getLocale(): Locale
            {
                return Locale::en();
            }

            public function setLocale(Locale $locale): void
            {
            }

            public function sorting(): SortBag
            {
                return new SortBag();
            }

            public function filtering(): FilterBag
            {
                return new FilterBag();
            }

            public function paginator(): Pagination
            {
                return Pagination::page();
            }
        };

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testProcessValidationError(): void
    {
        $middleware = new RequestValidationMiddleware();

        $doc = new ApivalkRequestDocumentation();
        $prop = new class('test') extends AbstractProperty {
            public function getType(): string
            {
                return 'string';
            }

            public function getPhpType(): string
            {
                return 'string';
            }

            public function getDocumentationArray(): array
            {
                return [];
            }
        };
        $prop->setIsRequired(true);

        $validator = $this->createStub(AbstractValidator::class);
        $validator->method('validate')->willReturn(new ValidatorResult(false, 'Invalid value'));
        $prop->addValidator($validator);

        $doc->addBodyProperty($prop);

        $request = new class($doc) implements ApivalkRequestInterface {
            private static $d;

            public function __construct($d)
            {
                self::$d = $d;
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function populate(Route $route, ApivalkRequestDocumentation $documentation, ServerRequestInterface $serverRequest): void
            {
            }

            public function getRuntimeDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function getMethod(): HttpMethodEnum
            {
                return $this->createStub(HttpMethodEnum::class);
            }

            public function header(): ParameterBag
            {
                return new ParameterBag();
            }

            public function query(): ParameterBag
            {
                return new ParameterBag();
            }

            public function body(): ParameterBag
            {
                $bag = new ParameterBag();
                $bag->set(new Parameter('test', 'val', 'val'));
                return $bag;
            }

            public function path(): ParameterBag
            {
                return new ParameterBag();
            }

            public function file(): FileBag
            {
                return new FileBag();
            }

            public function getAuthIdentity(): GuestAuthIdentity
            {
                return new GuestAuthIdentity([]);
            }

            public function setAuthIdentity(AbstractAuthIdentity $authIdentity
            ): void {
            }

            public function getIp(): string
            {
                return '127.0.0.1';
            }

            public function getServerRequest(): ServerRequestInterface
            {
                throw new \LogicException('not used by this test');
            }

            public function setServerRequest(ServerRequestInterface $serverRequest): void
            {
            }

            public function getApivalkTraceId(): string
            {
                return 'test-trace-id';
            }

            public function setApivalkTraceId(string $apivalkTraceId): void
            {
            }

            public function setIp(?string $ip): void
            {
            }

            public function getRateLimitResult(): ?RateLimitResult
            {
                return null;
            }

            public function setRateLimitResult(RateLimitResult $rateLimitResult): void
            {
            }

            public function getLocale(): Locale
            {
                return Locale::en();
            }

            public function setLocale(Locale $locale): void
            {
            }

            public function sorting(): SortBag
            {
                return new SortBag();
            }

            public function filtering(): FilterBag
            {
                return new FilterBag();
            }

            public function paginator(): Pagination
            {
                return Pagination::page();
            }
        };

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));
        $this->assertSame(422, $response->getStatusCode());
        $this->assertCount(1, $this->jsonOf($response)['errors']);
    }

    public function testFilterValidationSuccess(): void
    {
        $middleware = new RequestValidationMiddleware();

        $property = new StringProperty('status');
        $property->setIsRequired(false);

        $filter = new StringFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'active', null);

        $filterBag = new FilterBag();
        $filterBag->set($filter);

        $request = $this->createRequest(new ApivalkRequestDocumentation(), $filterBag);

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testFilterValidationFailsWithInvalidValue(): void
    {
        $middleware = new RequestValidationMiddleware();

        $property = new StringProperty('status');
        $property->setIsRequired(false);

        $validator = $this->createStub(AbstractValidator::class);
        $validator->method('validate')->willReturn(new ValidatorResult(false, 'Invalid value'));
        $property->addValidator($validator);

        $filter = new StringFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'invalid', null);

        $filterBag = new FilterBag();
        $filterBag->set($filter);

        $request = $this->createRequest(new ApivalkRequestDocumentation(), $filterBag);

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));
        $this->assertSame(422, $response->getStatusCode());
        $this->assertCount(1, $this->jsonOf($response)['errors']);
    }

    public function testFilterValidationSkipsNullValueWhenNotRequired(): void
    {
        $middleware = new RequestValidationMiddleware();

        $property = new StringProperty('status');
        $property->setIsRequired(false);

        $validator = $this->createStub(AbstractValidator::class);
        $validator->method('validate')->willReturn(new ValidatorResult(false, 'Invalid value'));
        $property->addValidator($validator);

        $filter = new StringFilter($property, OperatorEnum::Eq);

        $filterBag = new FilterBag();
        $filterBag->set($filter);

        $request = $this->createRequest(new ApivalkRequestDocumentation(), $filterBag);

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testAFilterTheClientDidNotSendIsNoError(): void
    {
        // properties are required by default; as a filter the same property is an optional query parameter
        $filterBag = new FilterBag();
        $filterBag->set(new StringFilter(new StringProperty('status'), OperatorEnum::Eq));

        $request = $this->createRequest(new ApivalkRequestDocumentation(), $filterBag);

        $response = $this->runMiddleware(new RequestValidationMiddleware(), $request, $this->createStub(Route::class));

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testDateTimeFilterDoesNotFatalOnTypedValue(): void
    {
        $property = new DateTimeProperty('started_from', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new DateTimeFilter($property, OperatorEnum::Gt);
        $filter->setCondition(OperatorEnum::Gt, new \DateTime('2024-01-15T14:30:00+00:00'), '2024-01-15T14:30:00+00:00');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testDateTimeFilterReportsErrorForUnparseableInput(): void
    {
        $property = new DateTimeProperty('started_from', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new DateTimeFilter($property, OperatorEnum::Gt);
        $filter->setCondition(OperatorEnum::Gt, null, 'not-a-datetime');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertCount(1, $this->jsonOf($response)['errors']);
    }

    public function testDateFilterDoesNotFatalOnTypedValue(): void
    {
        $property = new DateProperty('born_on', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new DateFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, new \DateTime('2024-01-15'), '2024-01-15');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testDateFilterReportsErrorForUnparseableInput(): void
    {
        $property = new DateProperty('born_on', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new DateFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, null, '15/01/2024');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testIntegerFilterPassesValidValue(): void
    {
        $property = new IntegerProperty('age', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new IntegerFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 42, '42');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testFloatFilterPassesValidValue(): void
    {
        $property = new FloatProperty('rating', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new FloatFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 4.5, '4.5');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testBooleanFilterPassesValidValue(): void
    {
        $property = new BooleanProperty('is_active', '', false);
        $property->init();
        $property->setIsRequired(false);

        $filter = new BooleanFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, true, 'true');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testEnumFilterPassesValidValue(): void
    {
        $property = new EnumProperty('status', '', ['active', 'inactive']);
        $property->init();
        $property->setIsRequired(false);

        $filter = new EnumFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'active', 'active');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testEnumFilterRejectsValueOutsideAllowedSet(): void
    {
        $property = new EnumProperty('status', '', ['active', 'inactive']);
        $property->init();
        $property->setIsRequired(false);

        $filter = new EnumFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'archived', 'archived');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testBinaryFilterPassesValidValue(): void
    {
        $property = new BinaryProperty('blob', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new BinaryFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'payload', 'payload');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testByteFilterPassesValidValue(): void
    {
        $property = new ByteProperty('blob', '');
        $property->init();
        $property->setIsRequired(false);

        $filter = new ByteFilter($property, OperatorEnum::Eq);
        $base64 = base64_encode('payload');
        $filter->setCondition(OperatorEnum::Eq, $base64, $base64);

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testRawValueOnlyTriggersValidation(): void
    {
        $property = new StringProperty('status', '');
        $property->setIsRequired(false);

        $validator = $this->createStub(AbstractValidator::class);
        $validator->method('validate')->willReturn(new ValidatorResult(false, 'Invalid value'));
        $property->addValidator($validator);

        $filter = new StringFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, null, 'something');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testEnumFilterRejectsInvalidValueViaFactoryAlone(): void
    {
        $property = new EnumProperty('status', '', ['active', 'inactive']);
        $property->setIsRequired(false);
        // no $property->init() — the filter constructor must register the validator

        $filter = new EnumFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'archived', 'archived');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertCount(1, $this->jsonOf($response)['errors']);
    }

    public function testIntegerFilterRejectsValueBelowMinimumViaFactoryAlone(): void
    {
        $property = new IntegerProperty('age', '');
        $property->setMinimumValue(0);
        $property->setIsRequired(false);
        // no $property->init()

        $filter = new IntegerFilter($property, OperatorEnum::Gt);
        $filter->setCondition(OperatorEnum::Gt, -1, '-1');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testStringFilterRejectsValueExceedingMaxLengthViaFactoryAlone(): void
    {
        $property = new StringProperty('name', '');
        $property->setMaxLength(5);
        $property->setIsRequired(false);
        // no $property->init()

        $filter = new StringFilter($property, OperatorEnum::Eq);
        $filter->setCondition(OperatorEnum::Eq, 'toolongvalue', 'toolongvalue');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testDateTimeFilterRejectsInvalidInputViaFactoryAlone(): void
    {
        $property = new DateTimeProperty('created_at', '');
        $property->setIsRequired(false);
        // no $property->init()

        $filter = new DateTimeFilter($property, OperatorEnum::Gt);
        $filter->setCondition(OperatorEnum::Gt, null, 'not-a-datetime');

        $response = $this->runFilterMiddleware($filter);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testWithoutTranslatorTheMessageStaysEnglish(): void
    {
        $response = $this->processMissingRequiredStatus(new RequestValidationMiddleware());

        $error = $this->jsonOf($response)['errors'][0];
        $this->assertSame('This field is required.', $error['message']);
        $this->assertSame(ValidationErrorEnum::FieldIsRequired->value, $error['key']);
    }

    public function testTranslatorReplacesTheMessageAndKeepsKeyAndParameter(): void
    {
        $translator = $this->createMock(ValidationMessageTranslatorInterface::class);
        $translator->expects($this->once())
            ->method('translate')
            ->with(
                $this->callback(
                    static fn(ValidatorResult $result): bool
                        => $result->getError() === ValidationErrorEnum::FieldIsRequired
                ),
                $this->callback(static fn(Locale $locale): bool => $locale->getTag() === Locale::de()->getTag())
            )
            ->willReturn('Dieses Feld ist erforderlich.');

        $response = $this->processMissingRequiredStatus(new RequestValidationMiddleware($translator), Locale::de());

        $error = $this->jsonOf($response)['errors'][0];
        $this->assertSame('Dieses Feld ist erforderlich.', $error['message']);
        $this->assertSame(ValidationErrorEnum::FieldIsRequired->value, $error['key']);
        $this->assertSame('status', $error['parameter']);
    }

    private function processMissingRequiredStatus(
        RequestValidationMiddleware $middleware,
        ?Locale $locale = null
    ): ResponseInterface {
        $documentation = new ApivalkRequestDocumentation();
        $documentation->addBodyProperty(new StringProperty('status'));

        $response = $this->runMiddleware(
            $middleware,
            $this->createRequest($documentation, null, $locale),
            $this->createStub(Route::class)
        );
        $this->assertSame(422, $response->getStatusCode());

        return $response;
    }

    private function runFilterMiddleware(FilterInterface $filter): ResponseInterface
    {
        $filterBag = new FilterBag();
        $filterBag->set($filter);

        $request = $this->createRequest(new ApivalkRequestDocumentation(), $filterBag);

        return $this->runMiddleware(new RequestValidationMiddleware(), $request, $this->createStub(Route::class));
    }

    private function createRequest(
        ApivalkRequestDocumentation $doc,
        ?FilterBag $filterBag = null,
        ?Locale $locale = null
    ): ApivalkRequestInterface {
        $fb = $filterBag ?? new FilterBag();

        return new class($doc, $fb, $locale ?? Locale::en()) implements ApivalkRequestInterface {
            private static $d;
            private static $fb;

            public function __construct($d, $fb, private readonly Locale $locale)
            {
                self::$d = $d;
                self::$fb = $fb;
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function populate(Route $route, ApivalkRequestDocumentation $documentation, ServerRequestInterface $serverRequest): void
            {
            }

            public function getRuntimeDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function getMethod(): HttpMethodEnum
            {
                return HttpMethodEnum::Get;
            }

            public function header(): ParameterBag
            {
                return new ParameterBag();
            }

            public function query(): ParameterBag
            {
                return new ParameterBag();
            }

            public function body(): ParameterBag
            {
                return new ParameterBag();
            }

            public function path(): ParameterBag
            {
                return new ParameterBag();
            }

            public function file(): FileBag
            {
                return new FileBag();
            }

            public function getAuthIdentity(): GuestAuthIdentity
            {
                return new GuestAuthIdentity([]);
            }

            public function setAuthIdentity(AbstractAuthIdentity $authIdentity
            ): void {
            }

            public function getIp(): string
            {
                return '127.0.0.1';
            }

            public function getServerRequest(): ServerRequestInterface
            {
                throw new \LogicException('not used by this test');
            }

            public function setServerRequest(ServerRequestInterface $serverRequest): void
            {
            }

            public function getApivalkTraceId(): string
            {
                return 'test-trace-id';
            }

            public function setApivalkTraceId(string $apivalkTraceId): void
            {
            }

            public function setIp(?string $ip): void
            {
            }

            public function getRateLimitResult(): ?RateLimitResult
            {
                return null;
            }

            public function setRateLimitResult(RateLimitResult $rateLimitResult): void
            {
            }

            public function getLocale(): Locale
            {
                return $this->locale;
            }

            public function setLocale(Locale $locale): void
            {
            }

            public function sorting(): SortBag
            {
                return new SortBag();
            }

            public function filtering(): FilterBag
            {
                return self::$fb;
            }

            public function paginator(): Pagination
            {
                return Pagination::page();
            }
        };
    }
}
