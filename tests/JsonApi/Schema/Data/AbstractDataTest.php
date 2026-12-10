<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Data;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\Tests\JsonApi\Double\DummyData;

class AbstractDataTest extends TestCase
{
    public function testSetPrimaryResources(): void
    {
        $dummyData = new DummyData();
        $dummyData->setPrimaryResources(
            [
                ["type" => "user", "id" => "1"],
                ["type" => "user", "id" => "2"],
            ]
        );

        $this->assertTrue($dummyData->hasPrimaryResource("user", "1"));
        $this->assertTrue($dummyData->hasPrimaryResource("user", "2"));
    }

    public function testAddNotYetIncludedPrimaryResource(): void
    {
        $dummyData = new DummyData();
        $dummyData->addPrimaryResource(["type" => "user", "id" => "1"]);

        $this->assertTrue($dummyData->hasPrimaryResource("user", "1"));
    }

    public function testAddAlreadyIncludedPrimaryResource(): void
    {
        $dummyData = new DummyData();
        $dummyData->addIncludedResource(["type" => "user", "id" => "1"]);
        $dummyData->addPrimaryResource(["type" => "user", "id" => "1"]);

        $this->assertFalse($dummyData->hasIncludedResource("user", "1"));
        $this->assertTrue($dummyData->hasPrimaryResource("user", "1"));
    }
}
