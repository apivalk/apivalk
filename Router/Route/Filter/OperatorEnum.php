<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

/**
 * Filter operators. The backing values are the wire names, so `OperatorEnum::Gte`
 * is what a client sends as `field[gte]=…`.
 */
enum OperatorEnum: string
{
    case Eq = 'eq';
    case Neq = 'neq';
    case In = 'in';
    case Gt = 'gt';
    case Gte = 'gte';
    case Lt = 'lt';
    case Lte = 'lte';
    case Like = 'like';
    case Contains = 'contains';
    case Null = 'null';

    /**
     * The controller-facing accessor, e.g. `gte` reads as `$filters->price->greaterThanOrEqual`.
     */
    public function accessor(): string
    {
        return match ($this) {
            self::Eq => 'equal',
            self::Neq => 'notEqual',
            self::In => 'in',
            self::Gt => 'greaterThan',
            self::Gte => 'greaterThanOrEqual',
            self::Lt => 'lessThan',
            self::Lte => 'lessThanOrEqual',
            self::Like => 'like',
            self::Contains => 'contains',
            self::Null => 'isNull',
        };
    }

    public static function fromAccessor(string $accessor): ?self
    {
        return array_find(self::cases(), static fn(self $operator): bool => $operator->accessor() === $accessor);
    }
}
