<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Hydrator\Relationship;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToManyRelationship;
use WoohooLabs\Yin\JsonApi\Schema\ResourceIdentifier;

class ToManyRelationshipTest extends TestCase
{
    public function testGetResourceIdentifiers(): void
    {
        $resourceIdentifier1 = (new ResourceIdentifier())->setType("user")->setId("1");
        $resourceIdentifier2 = (new ResourceIdentifier())->setType("user")->setId("2");

        $relationship = $this->createRelationship()
            ->addResourceIdentifier($resourceIdentifier1)
            ->addResourceIdentifier($resourceIdentifier2);
        $this->assertEquals([$resourceIdentifier1, $resourceIdentifier2], $relationship->getResourceIdentifiers());
    }

    public function testGetResourceIdentifierTypes(): void
    {
        $type = "user";
        $resourceIdentifier1 = (new ResourceIdentifier())->setType($type)->setId("1");
        $resourceIdentifier2 = (new ResourceIdentifier())->setType($type)->setId("2");

        $relationship = $this->createRelationship()
            ->addResourceIdentifier($resourceIdentifier1)
            ->addResourceIdentifier($resourceIdentifier2);
        $this->assertEquals([$type, $type], $relationship->getResourceIdentifierTypes());
    }

    public function testGetResourceIdentifierIds(): void
    {
        $id1 = "1";
        $resourceIdentifier1 = (new ResourceIdentifier())->setType("user")->setId($id1);
        $id2 = "2";
        $resourceIdentifier2 = (new ResourceIdentifier())->setType("user")->setId($id2);

        $relationship = $this->createRelationship()
            ->addResourceIdentifier($resourceIdentifier1)
            ->addResourceIdentifier($resourceIdentifier2);
        $this->assertEquals([$id1, $id2], $relationship->getResourceIdentifierIds());
    }

    public function testIsEmptyIsFalse(): void
    {
        $relationship = $this->createRelationship()
            ->addResourceIdentifier((new ResourceIdentifier()));

        $this->assertFalse($relationship->isEmpty());
    }

    public function testIsEmptyIsTrue(): void
    {
        $relationship = $this->createRelationship();

        $this->assertTrue($relationship->isEmpty());
    }

    private function createRelationship(): ToManyRelationship
    {
        return new ToManyRelationship();
    }
}
