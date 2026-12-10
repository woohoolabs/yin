<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\Link;

class LinkTest extends TestCase
{
    public function testGetHref(): void
    {
        $href = "https://example.com";

        $link = $this->createLink($href);

        $this->assertSame($href, $link->getHref());
    }

    public function testTransformAbsoluteLink(): void
    {
        $href = "https://example.com/api/users";

        $link = $this->createLink($href);

        $this->assertEquals($href, $link->transform(""));
    }

    public function testTransformRelativeLink(): void
    {
        $baseUri = "https://example.com/api";
        $href = "/users";

        $link = $this->createLink($href);

        $this->assertEquals($baseUri . $href, $link->transform($baseUri));
    }

    private function createLink(string $href): Link
    {
        return new Link($href);
    }
}
