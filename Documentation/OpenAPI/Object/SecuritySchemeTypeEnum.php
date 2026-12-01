<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Security scheme types of the OpenAPI specification; the backing values are the spelling the
 * specification requires.
 *
 * @see https://spec.openapis.org/oas/v3.2.0.html#fixed-fields-23
 */
enum SecuritySchemeTypeEnum: string
{
    case Http = 'http';
    case ApiKey = 'apiKey';
    case OAuth2 = 'oauth2';
    case OpenIdConnect = 'openIdConnect';
    case MutualTls = 'mutualTLS';
}
