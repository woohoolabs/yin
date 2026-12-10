<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Error;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;

class ErrorSourceTest extends TestCase
{
    public function testCreateFromPointer(): void
    {
        $pointer = "/data/attributes/name";

        $errorSource = $this->createErrorSource($pointer, "");
        $this->assertEquals($errorSource, ErrorSource::fromPointer($pointer));
    }

    public function testCreateFromParameter(): void
    {
        $parameter = "name";

        $errorSource = $this->createErrorSource("", $parameter);
        $this->assertEquals($errorSource, ErrorSource::fromParameter($parameter));
    }

    public function testGetPointer(): void
    {
        $pointer = "/data/attributes/name";

        $errorSource = $this->createErrorSource($pointer, "");
        $this->assertSame($pointer, $errorSource->getPointer());
    }

    public function testGetParameter(): void
    {
        $parameter = "name";

        $errorSource = $this->createErrorSource("", $parameter);
        $this->assertSame($parameter, $errorSource->getParameter());
    }

    public function testTransformWithPointer(): void
    {
        $pointer = "/data/attributes/name";

        $errorSource = $this->createErrorSource($pointer, "");

        $transformedErrorSource = [
            "pointer" => "/data/attributes/name",
        ];
        $this->assertEquals($transformedErrorSource, $errorSource->transform());
    }

    public function testTransformWithParameter(): void
    {
        $parameter = "name";

        $errorSource = $this->createErrorSource("", $parameter);

        $transformedErrorSource = [
            "parameter" => "name",
        ];
        $this->assertEquals($transformedErrorSource, $errorSource->transform());
    }

    public function testTransformWithBothAttributes(): void
    {
        $pointer = "/data/attributes/name";
        $parameter = "name";

        $errorSource = $this->createErrorSource($pointer, $parameter);

        $transformedErrorSource = [
            "pointer" => "/data/attributes/name",
            "parameter" => "name",
        ];
        $this->assertEquals($transformedErrorSource, $errorSource->transform());
    }

    private function createErrorSource(string $pointer, string $parameter): ErrorSource
    {
        return new ErrorSource($pointer, $parameter);
    }
}
