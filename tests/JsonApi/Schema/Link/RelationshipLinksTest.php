<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Link;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Link\Link;
use WoohooLabs\Yin\JsonApi\Schema\Link\RelationshipLinks;

class RelationshipLinksTest extends TestCase
{
    public function testCreateWithoutBaseUri(): void
    {
        $links = RelationshipLinks::createWithoutBaseUri();

        $this->assertSame("", $links->getBaseUri());
    }

    public function testCreateWithBaseUri(): void
    {
        $links = RelationshipLinks::createWithBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testSetBaseUri(): void
    {
        $links = $this->createRelationshipLinks();

        $links->setBaseUri("https://example.com");

        $this->assertSame("https://example.com", $links->getBaseUri());
    }

    public function testTransform(): void
    {
        $links = $this->createRelationshipLinks(
            "",
            new Link("https://example.com/articles/1/relationships/author"),
            new Link("https://example.com/articles/1/author")
        );

        $transformedLinks = $links->transform();

        $this->assertArrayHasKey("self", $transformedLinks);
        $this->assertArrayHasKey("related", $transformedLinks);
    }

    public function testGetSelfWhenEmpty(): void
    {
        $links = $this->createRelationshipLinks();

        $this->assertNull($links->getSelf());
    }

    public function testGetSelfWhenNotEmpty(): void
    {
        $self = new Link("https://example.com/api/users");

        $links = $this->createRelationshipLinks()->setSelf($self);

        $this->assertEquals($self, $links->getSelf());
    }

    public function testGetRelatedWhenEmpty(): void
    {
        $links = $this->createRelationshipLinks();

        $this->assertNull($links->getRelated());
    }

    public function testGetRelatedWhenNotEmpty(): void
    {
        $related = new Link("https://example.com/articles/1/author");

        $links = $this->createRelationshipLinks()->setRelated($related);

        $this->assertEquals($related, $links->getRelated());
    }

    public function testGetLinkWhenEmpty(): void
    {
        $links = $this->createRelationshipLinks();

        $this->assertNull($links->getLink("self"));
    }

    public function testGetLinkWhenNotEmpty(): void
    {
        $self = new Link("https://example.com/api/users");

        $links = $this->createRelationshipLinks()->setSelf($self);

        $this->assertEquals($self, $links->getLink("self"));
    }

    private function createRelationshipLinks(string $baseUri = "", ?Link $self = null, ?Link $related = null): RelationshipLinks
    {
        return new RelationshipLinks($baseUri, $self, $related);
    }
}
