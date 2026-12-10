<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Relationship;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Schema\Link\RelationshipLinks;
use WoohooLabs\Yin\JsonApi\Schema\Relationship\ToOneRelationship;
use WoohooLabs\Yin\JsonApi\Schema\Resource\ResourceInterface;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformation;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformer;
use WoohooLabs\Yin\Tests\JsonApi\Double\DummyData;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResource;

class ToOneRelationshipTest extends TestCase
{
    public function testTransformEmpty(): void
    {
        $transformation = new ResourceTransformation(
            new StubResource(),
            [],
            "",
            new StubJsonApiRequest(),
            "",
            "",
            "",
            new DefaultExceptionFactory()
        );
        $relationship = $this->createRelationship();

        $relationshipObject = $relationship->transform(
            $transformation,
            new ResourceTransformer(),
            new DummyData(),
            []
        );

        $this->assertEquals(
            [],
            $relationshipObject
        );
    }

    public function testTransformNull(): void
    {
        $transformation = new ResourceTransformation(
            new StubResource(),
            [],
            "",
            new StubJsonApiRequest(),
            "",
            "",
            "",
            new DefaultExceptionFactory()
        );
        $relationship = $this->createRelationship([], null, null, $transformation->resource);

        $relationshipObject = $relationship->transform(
            $transformation,
            new ResourceTransformer(),
            new DummyData(),
            []
        );

        $this->assertEquals(
            [
                "data" => null,
            ],
            $relationshipObject
        );
    }

    public function testTransform(): void
    {
        $relationship = $this->createRelationship(
            [],
            null,
            [],
            new StubResource("abc", "1")
        );

        $relationshipObject = $relationship->transform(
            new ResourceTransformation(
                new StubResource(),
                [],
                "",
                new StubJsonApiRequest(),
                "",
                "",
                "",
                new DefaultExceptionFactory()
            ),
            new ResourceTransformer(),
            new DummyData(),
            []
        );

        $this->assertEquals(
            [
                "data" => [
                    "type" => "abc",
                    "id" => "1",
                ],
            ],
            $relationshipObject
        );
    }

    /**
     * @param array<array-key, mixed>|null $data
     * @param array<mixed> $meta
     */
    private function createRelationship(
        array $meta = [],
        ?RelationshipLinks $links = null,
        ?array $data = [],
        ?ResourceInterface $resource = null
    ): ToOneRelationship {
        return new ToOneRelationship($meta, $links, $data, $resource);
    }
}
