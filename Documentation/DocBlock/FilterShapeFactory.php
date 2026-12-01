<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\DocBlock;

use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;

/**
 * Builds one shape per filter field. The operator accessors exist on the filter class
 * regardless, but the class carries every operator its type supports, so the generated
 * interface is what narrows the IDE down to the operators the field actually declares.
 */
final class FilterShapeFactory
{
    public static function build(string $requestName, FilterInterface $filter): DocBlockShape
    {
        $shape = new DocBlockShape($requestName, self::shapeType($filter->getField()));
        $phpType = $filter->getProperty()->getPhpType();

        if (str_contains($phpType, '\\') && $phpType[0] !== '\\') {
            $phpType = '\\' . $phpType;
        }

        $description = $filter->getProperty()->getPropertyDescription();

        foreach ($filter->getAllowedOperators() as $operator) {
            $shape->addCustomField(
                $operator->accessor(),
                self::returnType($operator, $phpType),
                trim($description . ', ' . self::operatorDescription($operator), ', ')
            );
        }

        $shape->addMethod('has(\\' . OperatorEnum::class . ' $operator)', 'bool');
        $shape->addMethod('raw(\\' . OperatorEnum::class . ' $operator)', 'string|null');

        return $shape;
    }

    /**
     * Lets the filtering shape stand in for FilterBag on its own. Naming both in a union
     * would resolve `$filters->field` through `FilterBag::__get()` as well, and report
     * `FilterInterface|null` next to the field shape.
     */
    public static function decorateBagShape(DocBlockShape $shape): void
    {
        $shape->extendsInterface('\\IteratorAggregate');
        $shape->addMethod('has(string $field)', 'bool');
        $shape->addMethod('get(string $field)', '\\' . FilterInterface::class . '|null');
        $shape->addMethod('all()', '\\' . FilterInterface::class . '[]');
        $shape->addMethod('count()', 'int');
    }

    public static function shapeType(string $field): string
    {
        return 'Filter' . str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $field)));
    }

    private static function operatorDescription(OperatorEnum $operator): string
    {
        return match ($operator) {
            OperatorEnum::Eq => 'exact match',
            OperatorEnum::Neq => 'excludes this value',
            OperatorEnum::In => 'matches any of the listed values',
            OperatorEnum::Gt => 'strictly greater',
            OperatorEnum::Gte => 'greater or equal',
            OperatorEnum::Lt => 'strictly lower',
            OperatorEnum::Lte => 'lower or equal',
            OperatorEnum::Like => 'pattern match',
            OperatorEnum::Contains => 'substring match',
            OperatorEnum::Null => 'true matches null, false matches non-null',
        };
    }

    private static function returnType(OperatorEnum $operator, string $phpType): string
    {
        if ($operator === OperatorEnum::Null) {
            return 'bool|null';
        }

        if ($operator === OperatorEnum::In) {
            return $phpType . '[]';
        }

        return $phpType . '|null';
    }
}
