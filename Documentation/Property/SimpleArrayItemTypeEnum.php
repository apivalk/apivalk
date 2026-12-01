<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

/**
 * Scalar item type of a {@see SimpleArrayProperty}.
 */
enum SimpleArrayItemTypeEnum: string
{
    case Int = 'int';
    case String = 'string';
    case Number = 'number';
    case Bool = 'bool';

    /** The item type as OpenAPI writes it. */
    public function openApiType(): string
    {
        return match ($this) {
            self::Int => 'integer',
            self::String => 'string',
            self::Number => 'number',
            self::Bool => 'boolean',
        };
    }

    /** The PHP type a validated item is cast to. */
    public function phpType(): string
    {
        return match ($this) {
            self::Int => 'int',
            self::String => 'string',
            self::Number => 'float',
            self::Bool => 'bool',
        };
    }
}
