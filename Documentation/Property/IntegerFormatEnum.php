<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

/**
 * OpenAPI formats of a integer property, published as the schema's `format`.
 */
enum IntegerFormatEnum: string
{
    case Int32 = 'int32';
    case Int64 = 'int64';
}
