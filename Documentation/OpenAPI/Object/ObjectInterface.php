<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

interface ObjectInterface
{
    /** @return array<array-key, mixed> the object as the OpenAPI document spells it */
    public function toArray(): array;
}
