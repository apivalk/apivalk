<?php

namespace App\Http;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Method\MethodFactory;

final class Methods
{
    // RenameClassRector already turned MethodInterface into the enum, the constant is still 3.x
    public function isGet(string $requestMethod): bool
    {
        return $requestMethod === HttpMethodEnum::METHOD_GET;
    }

    public function fromRequest(string $requestMethod): HttpMethodEnum
    {
        return MethodFactory::create($requestMethod);
    }
}

?>
-----
<?php

namespace App\Http;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Method\MethodFactory;

final class Methods
{
    // RenameClassRector already turned MethodInterface into the enum, the constant is still 3.x
    public function isGet(string $requestMethod): bool
    {
        return $requestMethod === \apivalk\apivalk\Http\Method\HttpMethodEnum::Get->value;
    }

    public function fromRequest(string $requestMethod): HttpMethodEnum
    {
        return \apivalk\apivalk\Http\Method\HttpMethodEnum::from(strtoupper($requestMethod));
    }
}

?>
