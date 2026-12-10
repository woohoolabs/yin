<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\LinkObject;

class LinkObjectTest extends TestCase
{
    public function testGetHref(): void
    {
        $href = "https://example.com/api/users";

        $link = $this->createLinkObject($href);
        $this->assertSame($href, $link->getHref());
    }

    public function testGetEmptyMeta(): void
    {
        $href = "https://example.com/api/users";

        $link = $this->createLinkObject($href);
        $this->assertEquals([], $link->getMeta());
    }

    public function testGetMeta(): void
    {
        $meta = ["abc" => "def"];

        $link = $this->createLinkWithMeta("", $meta);
        $this->assertEquals($meta, $link->getMeta());
    }

    public function testTransformAbsoluteLinkWithMeta(): void
    {
        $href = "https://example.com/api/users";
        $meta = ["abc" => "def"];

        $link = $this->createLinkWithMeta($href, $meta);

        $transformedLink = [
            "href" => $href,
            "meta" => $meta,
        ];
        $this->assertEquals($transformedLink, $link->transform(""));
    }

    public function testTransformRelativeLinkWithoutMeta(): void
    {
        $baseUri = "https://example.com/api";
        $href = "/users";

        $link = $this->createLinkObject($href);

        $transformedLink = [
            "href" => $baseUri . $href,
        ];
        $this->assertEquals($transformedLink, $link->transform($baseUri));
    }

    private function createLinkObject(string $href): LinkObject
    {
        return new LinkObject($href);
    }

    /**
     * @param array<mixed> $meta
     */
    private function createLinkWithMeta(string $href, array $meta): LinkObject
    {
        return new LinkObject($href, $meta);
    }
}
