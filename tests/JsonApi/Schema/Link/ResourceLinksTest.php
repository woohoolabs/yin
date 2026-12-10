<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\Link;
use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;

class ResourceLinksTest extends TestCase
{
    public function testCreateWithoutBaseUri(): void
    {
        $links = ResourceLinks::createWithoutBaseUri();

        $this->assertSame("", $links->getBaseUri());
    }

    public function testCreateWithBaseUri(): void
    {
        $links = ResourceLinks::createWithBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testSetBaseUri(): void
    {
        $links = $this->createResourceLinks();

        $links->setBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testTransform(): void
    {
        $links = $this->createResourceLinks("", new Link("https://example.com/articles/1"));

        $this->assertArrayHasKey("self", $links->transform());
    }

    public function testGetSelfWhenEmpty(): void
    {
        $links = $this->createResourceLinks();

        $this->assertNull($links->getSelf());
    }

    public function testGetSelfWhenNotEmpty(): void
    {
        $self = new Link("https://example.com/api/users");

        $links = $this->createResourceLinks()->setSelf($self);

        $this->assertEquals($self, $links->getSelf());
    }

    public function testGetLinkWhenEmpty(): void
    {
        $links = $this->createResourceLinks();

        $this->assertNull($links->getLink("self"));
    }

    public function testGetLinkWhenNotEmpty(): void
    {
        $self = new Link("https://example.com/api/users");

        $links = $this->createResourceLinks()->setSelf($self);

        $this->assertEquals($self, $links->getLink("self"));
    }

    private function createResourceLinks(string $baseUri = "", ?Link $self = null): ResourceLinks
    {
        return new ResourceLinks($baseUri, $self);
    }
}
