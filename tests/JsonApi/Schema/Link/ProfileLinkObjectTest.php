<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\ProfileLinkObject;

class ProfileLinkObjectTest extends TestCase
{
    public function testGetAliases(): void
    {
        $link = $this->createProfileLinkObject(["keyword" => "alias"]);

        $this->assertEquals(["keyword" => "alias"], $link->getAliases());
    }

    public function testGetAliasWhenPresent(): void
    {
        $link = $this->createProfileLinkObject(["keyword" => "alias"]);

        $this->assertSame("alias", $link->getAlias("keyword"));
    }

    public function testGetAliasWhenNotPresent(): void
    {
        $link = $this->createProfileLinkObject(["keyword" => "alias"]);

        $this->assertSame("", $link->getAlias("key"));
    }

    public function testAddAliases(): void
    {
        $link = $this->createProfileLinkObject();

        $link->addAlias("keyword1", "alias1");
        $link->addAlias("keyword2", "alias2");

        $this->assertEquals(["keyword1" => "alias1", "keyword2" => "alias2"], $link->getAliases());
    }

    public function testTransformLinkWithAlias(): void
    {
        $link = $this->createProfileLinkObject(["keyword" => "alias"]);

        $transformedLink = $link->transform("");

        $this->assertArrayHasKey("aliases", $transformedLink);
        $this->assertEquals(["keyword" => "alias"], $transformedLink["aliases"]);
    }

    public function testTransformLinkWithoutAlias(): void
    {
        $link = $this->createProfileLinkObject([]);

        $transformedLink = $link->transform("");

        $this->assertArrayNotHasKey("aliases", $transformedLink);
    }

    /**
     * @param array<string, string> $aliases
     */
    private function createProfileLinkObject(array $aliases = []): ProfileLinkObject
    {
        return new ProfileLinkObject("", [], $aliases);
    }
}
