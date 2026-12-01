<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Method;

/**
 * The HTTP methods a route can be bound to. The backing values are the method names as they
 * arrive in REQUEST_METHOD.
 */
enum HttpMethodEnum: string
{
    case Get = 'GET';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
    case Query = 'QUERY';
}
