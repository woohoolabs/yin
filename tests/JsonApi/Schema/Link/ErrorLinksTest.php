<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\ErrorLinks;
use WoohooLabs\Yin\JsonApi\Schema\Link\Link;

class ErrorLinksTest extends TestCase
{
    public function testCreateWithoutBaseUri(): void
    {
        $links = ErrorLinks::createWithoutBaseUri();

        $this->assertSame("", $links->getBaseUri());
    }

    public function testCreateWithBaseUri(): void
    {
        $links = ErrorLinks::createWithBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testSetBaseUri(): void
    {
        $links = $this->createErrorLinks();

        $links->setBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testTransform(): void
    {
        $linksObject = $this->createErrorLinks(
            "",
            new Link("https://example.com/api/errors/1"),
            [
                new Link("https://example.com/api/errors/type/1"),
                new Link("https://example.com/api/errors/type/2"),
            ]
        );

        $transformedLinks = $linksObject->transform();

        $this->assertArrayHasKey("about", $transformedLinks);
        $this->assertArrayHasKey("type", $transformedLinks);
        $this->assertSame(["https://example.com/api/errors/type/1", "https://example.com/api/errors/type/2"], $transformedLinks["type"]);
    }

    public function testGenericTypeLinkAndAdditionalTypesArePreserved(): void
    {
        $links = ErrorLinks::createWithBaseUri("https://example.com")
            ->setLink("type", new Link("/first"))
            ->addType(new Link("/second"));

        $this->assertSame(["https://example.com/first", "https://example.com/second"], $links->transform()["type"]);
    }

    public function testGetAboutWhenEmpty(): void
    {
        $linksObject = $this->createErrorLinks();

        $this->assertNull($linksObject->getAbout());
    }

    public function testGetAboutWhenNotEmpty(): void
    {
        $about = new Link("https://example.com/about");

        $linksObject = $this->createErrorLinks()->setAbout($about);
        $this->assertEquals($about, $linksObject->getAbout());
    }

    public function testGetTypeWhenEmpty(): void
    {
        $linksObject = $this->createErrorLinks();
        $this->assertEquals([], $linksObject->getTypes());
    }

    public function testGetTypeWhenNotEmpty(): void
    {
        $typeLink = new Link("https://example.com/errors/404");

        $linksObject = $this->createErrorLinks()->addType($typeLink);

        $this->assertContains($typeLink, $linksObject->getTypes());
    }

    public function testSetTypes(): void
    {
        $typeLink1 = new Link("https://example.com/errors/404");
        $typeLink2 = new Link("https://example.com/errors/405");

        $linksObject = $this->createErrorLinks()->setTypes([$typeLink1, $typeLink2]);

        $this->assertCount(2, $linksObject->getTypes());
        $this->assertEquals($typeLink1, $linksObject->getTypes()[0]);
        $this->assertEquals($typeLink2, $linksObject->getTypes()[1]);
    }

    public function testSetTypesWithSameHref(): void
    {
        $typeLink = new Link("https://example.com/errors/404");

        $linksObject = $this->createErrorLinks()->setTypes([$typeLink, $typeLink]);

        $this->assertCount(1, $linksObject->getTypes());
        $this->assertEquals($typeLink, $linksObject->getTypes()[0]);
    }

    /**
     * @param Link[] $types
     */
    private function createErrorLinks(string $baseUri = "", ?Link $about = null, array $types = []): ErrorLinks
    {
        return new ErrorLinks($baseUri, $about, $types);
    }
}
