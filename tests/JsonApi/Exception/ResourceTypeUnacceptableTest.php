<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ResourceTypeUnacceptable;

class ResourceTypeUnacceptableTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("", []);

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("409", $errors[0]->getStatus());
    }

    public function testGetCurrentType(): void
    {
        $exception = $this->createException("book", []);

        $type = $exception->getCurrentType();

        $this->assertEquals("book", $type);
    }

    public function testGetAcceptedTypes(): void
    {
        $exception = $this->createException("", ["book"]);

        $types = $exception->getAcceptedTypes();

        $this->assertEquals(["book"], $types);
    }

    /**
     * @param array<string> $acceptedTypes
     */
    private function createException(string $type, array $acceptedTypes): ResourceTypeUnacceptable
    {
        return new ResourceTypeUnacceptable($type, $acceptedTypes);
    }
}
