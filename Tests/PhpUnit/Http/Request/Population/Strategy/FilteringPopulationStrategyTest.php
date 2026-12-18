<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\EnumProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\FilteringPopulationStrategy;
use apivalk\apivalk\Router\Route\Filter\BooleanFilter;
use apivalk\apivalk\Router\Route\Filter\DateFilter;
use apivalk\apivalk\Router\Route\Filter\DateTimeFilter;
use apivalk\apivalk\Router\Route\Filter\EnumFilter;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\IntegerFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use apivalk\apivalk\Router\Route\Filter\StringFilter;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class FilteringPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private ?\DateTimeZone $dateTimeTimezone = null;

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)
            ->withQueryParams($this->query)
            ->withAttribute(RequestPopulationContext::DATE_TIME_TIMEZONE_ATTRIBUTE, $this->dateTimeTimezone);
    }

    /**
     * @param FilterInterface[] $filters
     */
    private function populate(array $filters): FilterBag
    {
        $route = Route::get('/api/v1/animals');
        $route->filtering($filters);

        $request = $this->makeRequest();
        new FilteringPopulationStrategy()->populate(
            $request,
            new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest())
        );

        return $request->filtering();
    }

    /**
     * A list has no string keys, so it cannot be an operator map. It means the same as the
     * comma-separated form, which is what lets a QUERY body send a real JSON array.
     */
    public function testFlatListResolvesToTheDefaultInOperator(): void
    {
        $this->query['status'] = ['draft', 'active'];

        $filters = $this->populate([
            new EnumFilter(new EnumProperty('status', 'Status', ['draft', 'active']), OperatorEnum::In),
        ]);

        $this->assertSame(['draft', 'active'], $filters->get('status')->in);
        $this->assertSame([], $filters->getViolations());
    }

    public function testFlatListIsStillAViolationWhenTheDefaultOperatorIsNotIn(): void
    {
        $this->query['status'] = ['draft', 'active'];

        $filters = $this->populate([
            new EnumFilter(new EnumProperty('status', 'Status', ['draft', 'active']), OperatorEnum::Eq, OperatorEnum::In),
        ]);

        $this->assertSame([], $filters->get('status')->conditions());
        $this->assertCount(2, $filters->getViolations());
    }

    public function testOperatorMapIsStillReadAsAnOperatorMap(): void
    {
        $this->query['status'] = ['in' => 'draft,active'];

        $filters = $this->populate([
            new EnumFilter(new EnumProperty('status', 'Status', ['draft', 'active']), OperatorEnum::In),
        ]);

        $this->assertSame(['draft', 'active'], $filters->get('status')->in);
        $this->assertSame([], $filters->getViolations());
    }

    public function testBooleanFilterReadsTheWireValueRatherThanCastingEveryStringToTrue(): void
    {
        $this->query['is_primary'] = 'false';

        $filters = $this->populate([
            new BooleanFilter(new BooleanProperty('is_primary', 'Is primary', false), OperatorEnum::Eq),
        ]);

        $this->assertFalse($filters->get('is_primary')->equal);
    }

    public function testBooleanFilterNullsAValueThatIsNotABoolean(): void
    {
        $this->query['is_primary'] = 'schwurbel';

        $filters = $this->populate([
            new BooleanFilter(new BooleanProperty('is_primary', 'Is primary', false), OperatorEnum::Eq),
        ]);

        // The validation middleware turns the null into a 422, a `true` would have passed.
        $this->assertNull($filters->get('is_primary')->equal);
    }

    public function testDeclaredFilterWithoutInputIsPresentButEmpty(): void
    {
        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Eq)]);

        $this->assertTrue($filters->has('status'));
        $this->assertSame([], $filters->get('status')->conditions());
        $this->assertFalse($filters->get('status')->has(OperatorEnum::Eq));
    }

    public function testFlatNotationUsesTheFirstDeclaredOperator(): void
    {
        $this->query['status'] = 'active';

        $filters = $this->populate([
            new StringFilter(new StringProperty('status'), OperatorEnum::Eq, OperatorEnum::Like),
        ]);

        $this->assertTrue($filters->get('status')->has(OperatorEnum::Eq));
        $this->assertSame('active', $filters->status->equal);
        $this->assertSame('active', $filters->get('status')->raw(OperatorEnum::Eq));
        $this->assertFalse($filters->get('status')->has(OperatorEnum::Like));
    }

    public function testBracketNotationCarriesSeveralOperatorsOnOneField(): void
    {
        $this->query['weight'] = ['gte' => '5', 'lte' => '20'];

        $filters = $this->populate([
            new IntegerFilter(new IntegerProperty('weight'), OperatorEnum::Gte, OperatorEnum::Lte),
        ]);

        $this->assertSame(5, $filters->weight->greaterThanOrEqual);
        $this->assertSame(20, $filters->weight->lessThanOrEqual);
        $this->assertSame('5', $filters->get('weight')->raw(OperatorEnum::Gte));
    }

    public function testValuesAreCastToThePropertyType(): void
    {
        $this->query['born'] = ['gt' => '2020-01-15'];

        $filters = $this->populate([new DateFilter(new DateProperty('born'), OperatorEnum::Gt)]);

        $this->assertInstanceOf(\DateTimeImmutable::class, $filters->born->greaterThan);
    }

    public function testDateTimeValuesAreConvertedToTheConfiguredTimezone(): void
    {
        $this->dateTimeTimezone = new \DateTimeZone('Europe/Berlin');
        $this->query['paid_at'] = ['gte' => '2026-11-01T10:00:00Z'];

        $filters = $this->populate([
            new DateTimeFilter(new DateTimeProperty('paid_at'), OperatorEnum::Gte, OperatorEnum::In),
        ]);

        $this->assertSame(
            '2026-11-01T11:00:00+01:00',
            $filters->paid_at->greaterThanOrEqual->format(\DateTimeInterface::RFC3339)
        );
        $this->assertSame('2026-11-01T10:00:00Z', $filters->get('paid_at')->raw(OperatorEnum::Gte));
    }

    public function testDateTimeInListItemsAreConvertedToTheConfiguredTimezone(): void
    {
        $this->dateTimeTimezone = new \DateTimeZone('Europe/Berlin');
        $this->query['paid_at'] = ['in' => '2026-11-01T10:00:00Z,2026-07-01T10:00:00Z'];

        $filters = $this->populate([new DateTimeFilter(new DateTimeProperty('paid_at'), OperatorEnum::In)]);

        $this->assertSame(
            ['2026-11-01T11:00:00+01:00', '2026-07-01T12:00:00+02:00'],
            array_map(
                static fn(\DateTimeImmutable $value): string => $value->format(\DateTimeInterface::RFC3339),
                $filters->paid_at->in
            )
        );
    }

    public function testInIsSplitOnCommasAndCastPerItem(): void
    {
        $this->query['weight'] = ['in' => '5, 20,7'];

        $filters = $this->populate([new IntegerFilter(new IntegerProperty('weight'), OperatorEnum::In)]);

        $this->assertSame([5, 20, 7], $filters->weight->in);
    }

    public function testNullOperatorTakesABoolean(): void
    {
        $this->query['status'] = ['null' => 'true'];

        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Null)]);

        $this->assertTrue($filters->status->isNull);
    }

    public function testAnOperatorTheFieldDoesNotAllowBecomesAViolation(): void
    {
        $this->query['status'] = ['like' => 'act'];

        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Eq)]);

        $this->assertSame([['field' => 'status', 'operator' => 'like']], $filters->getViolations());
        $this->assertSame([], $filters->get('status')->conditions());
    }

    public function testAnUnknownOperatorBecomesAViolation(): void
    {
        $this->query['status'] = ['0' => 'active'];

        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Eq)]);

        $this->assertSame([['field' => 'status', 'operator' => '0']], $filters->getViolations());
    }

    public function testANonScalarOperatorValueBecomesAViolation(): void
    {
        $this->query['status'] = ['eq' => ['active', 'draft']];

        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Eq)]);

        $this->assertSame([['field' => 'status', 'operator' => 'eq']], $filters->getViolations());
    }

    public function testTheLegacyFilterWrapperNoLongerResolves(): void
    {
        $this->query['filter'] = ['status' => 'active'];

        $filters = $this->populate([new StringFilter(new StringProperty('status'), OperatorEnum::Eq)]);

        $this->assertSame([], $filters->get('status')->conditions());
        $this->assertSame([], $filters->getViolations());
    }

    public function testPopulationDoesNotMutateTheRouteFilter(): void
    {
        $this->query['status'] = 'active';

        $declared = new StringFilter(new StringProperty('status'), OperatorEnum::Eq);
        $route = Route::get('/api/v1/animals');
        $route->filtering([$declared]);

        $request = $this->makeRequest();
        new FilteringPopulationStrategy()->populate(
            $request,
            new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest())
        );

        $this->assertSame('active', $request->filtering()->status->equal);
        $this->assertSame([], $declared->conditions());
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class() extends AbstractApivalkRequest {
            private readonly ParameterBag $queryBag;
            private FilterBag $filterBag;

            public function __construct()
            {
                $this->queryBag = new ParameterBag();
                $this->filterBag = new FilterBag();
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function query(): ParameterBag
            {
                return $this->queryBag;
            }

            public function setFilterBag(FilterBag $bag): void
            {
                $this->filterBag = $bag;
            }

            public function filtering(): FilterBag
            {
                return $this->filterBag;
            }
        };
    }
}
