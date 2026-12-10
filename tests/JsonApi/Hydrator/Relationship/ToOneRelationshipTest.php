<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Hydrator\Relationship;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToOneRelationship;
use WoohooLabs\Yin\JsonApi\Schema\ResourceIdentifier;

class ToOneRelationshipTest extends TestCase
{
    public function testGetResourceIdentifierWhenSetInConstructor(): void
    {
        $resourceIdentifier = (new ResourceIdentifier())->setType("user")->setId("1");

        $relationship = $this->createRelationship($resourceIdentifier);
        $this->assertEquals($resourceIdentifier, $relationship->getResourceIdentifier());
    }

    public function testSetResourceIdentifier(): void
    {
        $resourceIdentifier = (new ResourceIdentifier())->setType("user")->setId("1");

        $relationship = $this->createRelationship()->setResourceIdentifier($resourceIdentifier);
        $this->assertEquals($resourceIdentifier, $relationship->getResourceIdentifier());
    }

    public function testIsEmptyIsFalse(): void
    {
        $relationship = $this->createRelationship(new ResourceIdentifier());

        $this->assertFalse($relationship->isEmpty());
    }

    public function testIsEmptyIsTrue(): void
    {
        $relationship = $this->createRelationship();

        $this->assertTrue($relationship->isEmpty());
    }

    private function createRelationship(?ResourceIdentifier $resourceIdentifier = null): ToOneRelationship
    {
        return new ToOneRelationship($resourceIdentifier);
    }
}
