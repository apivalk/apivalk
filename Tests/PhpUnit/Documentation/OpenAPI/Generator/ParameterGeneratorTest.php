<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Generator;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Generator\ParameterGenerator;
use apivalk\apivalk\Documentation\Property\StringProperty;

final class ParameterGeneratorTest extends TestCase
{
    public function testParameterGenerator(): void
    {
        $generator = new ParameterGenerator();
        $prop = new StringProperty('name', 'Desc');
        $parameter = $generator->generate($prop, 'query');
        
        $this->assertSame('name', $parameter->getName());
        $this->assertSame('query', $parameter->getIn());
        $this->assertSame('Desc', $parameter->getDescription());
    }
}
