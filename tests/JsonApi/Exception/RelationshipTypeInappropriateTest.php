<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\RelationshipTypeInappropriate;

class RelationshipTypeInappropriateTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("", "", "");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetRelationshipName(): void
    {
        $exception = $this->createException("rel", "", "");

        $relationshipName = $exception->getRelationshipName();

        $this->assertSame("rel", $relationshipName);
    }

    public function testGetCurrentRelationshipType(): void
    {
        $exception = $this->createException("", "type", "");

        $relationshipType = $exception->getCurrentRelationshipType();

        $this->assertSame("type", $relationshipType);
    }

    public function testGetExpectedRelationshipType(): void
    {
        $exception = $this->createException("", "", "type");

        $relationshipType = $exception->getExpectedRelationshipType();

        $this->assertSame("type", $relationshipType);
    }

    private function createException(string $name, string $type, string $expectedType): RelationshipTypeInappropriate
    {
        return new RelationshipTypeInappropriate($name, $type, $expectedType);
    }
}
