<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

/**
 * OpenAPI formats of a float property, published as the schema's `format`.
 */
enum FloatFormatEnum: string
{
    case Float = 'float';
    case Double = 'double';
}
