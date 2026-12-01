<?php

declare(strict_types=1);

namespace apivalk\apivalk\Resource;

/**
 * The CRUD context a resource or property collection is rendered in. The backing values end up
 * in generated request class names (`AnimalCreateRequest`) and response descriptions.
 */
enum ResourceModeEnum: string
{
    case List = 'list';
    case View = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
}
