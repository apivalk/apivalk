<?php

namespace App;

use apivalk\apivalk\ApivalkConfiguration;
use apivalk\apivalk\Http\Method\MethodFactory;
use apivalk\apivalk\Http\Renderer\JsonRenderer;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Router\Route\Filter\Operator;

final class PetResource extends AbstractResource
{
    public function toArray(string $mode): array
    {
        return $mode === self::MODE_LIST ? [] : ['id' => 1];
    }
}

final class Bootstrap
{
    public function configure($router, $localization, $handler): void
    {
        $full = new ApivalkConfiguration($router, null, null, null, null, $localization);
        $withRenderer = new ApivalkConfiguration($router, new JsonRenderer(), $handler);
        $alreadyMigrated = new ApivalkConfiguration($router, null, null, null, $localization);
        $method = MethodFactory::create('get');
        $isGte = $operator === Operator::GTE;
    }
}

?>
-----
<?php

namespace App;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\ApivalkConfiguration;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Router\Route\Filter\Operator;

final class PetResource extends AbstractResource
{
    public function toArray(ResourceModeEnum $mode): array
    {
        return $mode === ResourceModeEnum::List ? [] : ['id' => 1];
    }
}

final class Bootstrap
{
    public function configure($router, $localization, $handler): void
    {
        $full = new ApivalkConfiguration($router, null, null, null, $localization);
        $withRenderer = new ApivalkConfiguration($router, $handler);
        $alreadyMigrated = new ApivalkConfiguration($router, null, null, null, $localization);
        $method = HttpMethodEnum::from(strtoupper('get'));
        $isGte = $operator === Operator::GTE;
    }
}

?>
