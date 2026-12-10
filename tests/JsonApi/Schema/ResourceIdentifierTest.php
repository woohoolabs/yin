<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema;

use PHPUnit\Framework\TestCase;
use TypeError;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierIdInvalid;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierIdMissing;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierTypeInvalid;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierTypeMissing;
use WoohooLabs\Yin\JsonApi\Schema\ResourceIdentifier;

class ResourceIdentifierTest extends TestCase
{
    public function testReadingAnUnsetTypeFails(): void
    {
        $this->expectException(TypeError::class);
        (new ResourceIdentifier())->getType();
    }

    public function testReadingAnUnsetIdFails(): void
    {
        $this->expectException(TypeError::class);
        (new ResourceIdentifier())->getId();
    }

    public function testFromArrayWithMissingType(): void
    {
        $this->expectException(ResourceIdentifierTypeMissing::class);

        ResourceIdentifier::fromArray(["id" => "1"], new DefaultExceptionFactory());
    }

    public function testFromArrayWithNotStringType(): void
    {
        $this->expectException(ResourceIdentifierTypeInvalid::class);

        ResourceIdentifier::fromArray(["type" => 0, "id" => 1], new DefaultExceptionFactory());
    }

    public function testFromArrayWithMissingId(): void
    {
        $this->expectException(ResourceIdentifierIdMissing::class);

        ResourceIdentifier::fromArray(["type" => "user"], new DefaultExceptionFactory());
    }

    public function testFromArrayWithNotStringId(): void
    {
        $this->expectException(ResourceIdentifierIdInvalid::class);

        ResourceIdentifier::fromArray(["type" => "abc", "id" => 1], new DefaultExceptionFactory());
    }

    public function testFromArrayWithZeroTypeAndId(): void
    {
        $resourceIdentifier = $this->createResourceIdentifier()
            ->setType("0")
            ->setId("0");

        $resourceIdentifierFromArray = ResourceIdentifier::fromArray(
            [
                "type" => "0",
                "id" => "0",
            ],
            new DefaultExceptionFactory()
        );

        $this->assertEquals($resourceIdentifier, $resourceIdentifierFromArray);
    }

    public function testFromArray(): void
    {
        $resourceIdentifier = $this->createResourceIdentifier()
            ->setType("user")
            ->setId("1");

        $resourceIdentifierFromArray = ResourceIdentifier::fromArray(
            [
                "type" => "user",
                "id" => "1",
            ],
            new DefaultExceptionFactory()
        );

        $this->assertEquals($resourceIdentifier, $resourceIdentifierFromArray);
    }

    public function testFromArrayWithMeta(): void
    {
        $resourceIdentifier = $this->createResourceIdentifier()
            ->setType("user")
            ->setId("1")
            ->setMeta(["abc" => "def"]);

        $resourceIdentifierFromArray = ResourceIdentifier::fromArray(
            [
                "type" => "user",
                "id" => "1",
                "meta" => ["abc" => "def"],
            ],
            new DefaultExceptionFactory()
        );

        $this->assertEquals($resourceIdentifier, $resourceIdentifierFromArray);
    }

    public function testGetType(): void
    {
        $link = $this->createResourceIdentifier()
            ->setType("abc");

        $id = $link->getType();

        $this->assertSame("abc", $id);
    }

    public function testGetId(): void
    {
        $link = $this->createResourceIdentifier()
            ->setId("123");

        $id = $link->getId();

        $this->assertSame("123", $id);
    }

    private function createResourceIdentifier(): ResourceIdentifier
    {
        return new ResourceIdentifier();
    }
}
