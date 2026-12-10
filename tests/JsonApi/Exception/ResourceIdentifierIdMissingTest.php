<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierIdMissing;

class ResourceIdentifierIdMissingTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException();

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetResourceIdentifier(): void
    {
        $exception = $this->createException(["type" => "abc"]);

        $resourceIdentifier = $exception->getResourceIdentifier();

        $this->assertEquals(["type" => "abc"], $resourceIdentifier);
    }

    /**
     * @param array<array-key, mixed> $resourceIdentifier
     */
    private function createException(array $resourceIdentifier = []): ResourceIdentifierIdMissing
    {
        return new ResourceIdentifierIdMissing($resourceIdentifier);
    }
}
