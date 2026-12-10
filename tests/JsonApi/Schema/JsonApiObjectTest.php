<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\JsonApiObject;

class JsonApiObjectTest extends TestCase
{
    public function testGetVersion(): void
    {
        $jsonApi = $this->createJsonApiObject("1.0");

        $version = $jsonApi->getVersion();

        $this->assertSame("1.0", $version);
    }

    public function testGetMeta(): void
    {
        $jsonApi = $this->createJsonApiObject("", ["abc" => "def"]);

        $meta = $jsonApi->getMeta();

        $this->assertEquals(["abc" => "def"], $meta);
    }

    public function testSetMeta(): void
    {
        $jsonApi = $this->createJsonApiObject("")
            ->setMeta(["abc" => "def"]);

        $meta = $jsonApi->getMeta();

        $this->assertEquals(["abc" => "def"], $meta);
    }

    public function testTransformWithEmptyVersion(): void
    {
        $jsonApi = $this->createJsonApiObject("", ["abc" => "def"]);

        $jsonApiObject = $jsonApi->transform();

        $this->assertEquals(
            [
                "meta" => ["abc" => "def"],
            ],
            $jsonApiObject
        );
    }

    public function testTransformWithEmptyMeta(): void
    {
        $jsonApi = $this->createJsonApiObject("1.0", ["abc" => "def"]);

        $jsonApiObject = $jsonApi->transform();

        $this->assertEquals(
            [
                "version" => "1.0",
                "meta" => ["abc" => "def"],
            ],
            $jsonApiObject
        );
    }

    /**
     * @param array<mixed> $meta
     */
    private function createJsonApiObject(string $version, array $meta = []): JsonApiObject
    {
        return new JsonApiObject($version, $meta);
    }
}
