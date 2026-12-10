<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Document;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Resource\ResourceInterface;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubCollectionDocument;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResource;

class AbstractCollectionDocumentTest extends TestCase
{
    public function testGetResource(): void
    {
        $resource = new StubResource();

        $collectionDocument = $this->createCollectionDocument($resource);

        $this->assertEquals($resource, $collectionDocument->getResource());
    }

    public function testHasItemsTrue(): void
    {
        $resource = new StubResource();

        $collectionDocument = $this->createCollectionDocument($resource, [[], []]);

        $this->assertTrue($collectionDocument->getHasItems());
    }

    public function testHasItemsFalse(): void
    {
        $resource = new StubResource();

        $collectionDocument = $this->createCollectionDocument($resource, []);

        $this->assertFalse($collectionDocument->getHasItems());
    }

    public function testGetItemsFalse(): void
    {
        $resource = new StubResource();

        $collectionDocument = $this->createCollectionDocument($resource, []);

        $this->assertFalse($collectionDocument->getHasItems());
    }

    /**
     * @param iterable<mixed> $object
     */
    private function createCollectionDocument(?ResourceInterface $resource = null, iterable $object = []): StubCollectionDocument
    {
        return new StubCollectionDocument(null, [], null, $resource, $object);
    }
}
