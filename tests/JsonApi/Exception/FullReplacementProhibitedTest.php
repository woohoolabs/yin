<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\FullReplacementProhibited;

class FullReplacementProhibitedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("authors");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("403", $errors[0]->getStatus());
    }

    public function testGetRelationshipName(): void
    {
        $exception = $this->createException("authors");

        $relationshipName = $exception->getRelationshipName();

        $this->assertSame("authors", $relationshipName);
    }

    private function createException(string $relationshipName): FullReplacementProhibited
    {
        return new FullReplacementProhibited($relationshipName);
    }
}
