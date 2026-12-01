<?php

declare(strict_types=1);

use apivalk\apivalk\Rector\Rule\HttpMethodClassesToEnumRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()->withRules([HttpMethodClassesToEnumRector::class]);
