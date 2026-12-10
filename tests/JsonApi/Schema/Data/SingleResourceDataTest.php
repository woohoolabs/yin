<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Data;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Data\SingleResourceData;

class SingleResourceDataTest extends TestCase
{
    public function testGetNonExistentResource(): void
    {
        $resources = [
            [
                "type" => "resource",
                "id" => "1",
            ],
        ];

        $data = $this->createData()->setIncludedResources($resources);
        $this->assertNull($data->getResource("resource", "2"));
        $this->assertNull($data->getResource("resources", "1"));
    }

    public function testGetResource(): void
    {
        $resource = [
            "type" => "resource",
            "id" => "1",
        ];

        $data = $this->createData()->addIncludedResource($resource);
        $this->assertEquals($resource, $data->getResource("resource", "1"));
    }

    public function testIsEmptyByDefault(): void
    {
        $included = $this->createData();
        $this->assertFalse($included->hasIncludedResources());
    }

    public function testIsEmptyWhenIncludingNoResource(): void
    {
        $resources = [
            [
                "type" => "resource",
                "id" => "1",
            ],
        ];

        $data = $this->createData()->setIncludedResources($resources);
        $this->assertTrue($data->hasIncludedResources());
    }

    public function testIsEmptyWhenIncludingResources(): void
    {
        $resources = [];

        $data = $this->createData()->setIncludedResources($resources);
        $this->assertFalse($data->hasIncludedResources());
    }

    public function testAddResource(): void
    {
        $resource = [
            "type" => "resource",
            "id" => "1",
        ];

        $data = $this->createData()->addIncludedResource($resource);
        $this->assertEquals($resource, $data->getResource("resource", "1"));
    }

    public function testTransformEmpty(): void
    {
        $data = $this->createData();

        $this->assertEquals([], $data->transformIncluded());
    }

    public function testTransform(): void
    {
        $data = $this->createData()->setIncludedResources([
            ["type" => "item", "id" => "1"],
            ["type" => "resource", "id" => "2"],
            ["type" => "resource", "id" => "1"],
            ["type" => "item", "id" => "2"],
            ["type" => "item", "id" => "1"],
            ["type" => "resource", "id" => "2"],
        ]);

        $this->assertEquals(
            [
                ["type" => "item", "id" => "1"],
                ["type" => "resource", "id" => "2"],
                ["type" => "resource", "id" => "1"],
                ["type" => "item", "id" => "2"],
            ],
            $data->transformIncluded()
        );
    }

    public function testTransformSinglePrimaryResources(): void
    {
        $data = $this->createData();

        $data->addPrimaryResource(["type" => "user", "id" => "1"]);

        $this->assertEquals(["type" => "user", "id" => "1"], $data->transformPrimaryData());
    }

    public function testTransformMultiplePrimaryResources(): void
    {
        $data = $this->createData();

        $data->setPrimaryResources(
            [
                ["type" => "user", "id" => "1"],
                ["type" => "user", "id" => "2"],
                ["type" => "dog", "id" => "4"],
                ["type" => "dog", "id" => "3"],
                ["type" => "user", "id" => "3"],
            ]
        );

        $this->assertEquals(["type" => "user", "id" => "1"], $data->transformPrimaryData());
    }

    private function createData(): SingleResourceData
    {
        return new SingleResourceData();
    }
}
