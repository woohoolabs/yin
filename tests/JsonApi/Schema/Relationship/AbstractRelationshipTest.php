<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Relationship;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Schema\Link\RelationshipLinks;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformation;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformer;
use WoohooLabs\Yin\Tests\JsonApi\Double\DummyData;
use WoohooLabs\Yin\Tests\JsonApi\Double\FakeRelationship;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResource;

class AbstractRelationshipTest extends TestCase
{
    public function testCreateWithData(): void
    {
        $relationship = FakeRelationship::createWithData([], new StubResource());

        $data = $relationship->getRelationshipData();

        $this->assertEquals([], $data);
    }

    public function testCreateWithLinks(): void
    {
        $relationship = FakeRelationship::createWithLinks(new RelationshipLinks());

        $links = $relationship->getLinks();

        $this->assertNotNull($links);
    }

    public function testCreateWithMeta(): void
    {
        $relationship = FakeRelationship::createWithMeta(["abc" => "def"]);

        $meta = $relationship->getMeta();

        $this->assertEquals(["abc" => "def"], $meta);
    }

    public function testSetLinks(): void
    {
        $relationship = FakeRelationship::create();

        $relationship->setLinks(new RelationshipLinks());

        $this->assertNotNull($relationship->getLinks());
    }

    public function testSetData(): void
    {
        $relationship = $this->createRelationship();

        $relationship->setData(["id" => 1], new StubResource());

        $this->assertEquals(["id" => 1], $relationship->getRelationshipData());
    }

    public function testSetDataAsCallable(): void
    {
        $relationship = $this->createRelationship();

        $relationship->setDataAsCallable(
            function (): array {
                return ["id" => 1];
            },
            new StubResource()
        );
        $data = $relationship->getRelationshipData();

        $this->assertEquals(
            ["id" => 1],
            $data
        );
    }

    public function testDataNotOmittedByDefault(): void
    {
        $relationship = $this->createRelationship();

        $isDataOmittedWhenNotIncluded = $relationship->isOmitDataWhenNotIncluded();

        $this->assertFalse($isDataOmittedWhenNotIncluded);
    }

    public function testOmitDataWhenNotIncluded(): void
    {
        $relationship = $this->createRelationship();

        $relationship->omitDataWhenNotIncluded();

        $this->assertTrue($relationship->isOmitDataWhenNotIncluded());
    }

    public function testTransformWithMeta(): void
    {
        $relationship = $this->createRelationship()
            ->setMeta(["abc" => "def"]);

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
                "meta" => [
                    "abc" => "def",
                ],
                "data" => [],
            ],
            $relationshipObject
        );
    }

    public function testTransformWithLinks(): void
    {
        $relationship = $this->createRelationship()
            ->setLinks(new RelationshipLinks());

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
                "links" => [],
                "data" => [],
            ],
            $relationshipObject
        );
    }

    public function testTransformWhenNotIncludedField(): void
    {
        $relationship = $this->createRelationship();

        $relationshipObject = $relationship->transform(
            new ResourceTransformation(
                new StubResource("user1"),
                [],
                "user1",
                new StubJsonApiRequest(["fields" => ["user1" => ""]]),
                "",
                "rel",
                "rel",
                new DefaultExceptionFactory()
            ),
            new ResourceTransformer(),
            new DummyData(),
            []
        );

        $this->assertNull($relationshipObject);
    }

    public function testTransformWithEmptyData(): void
    {
        $relationship = $this->createRelationship();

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
                "data" => [],
            ],
            $relationshipObject
        );
    }

    public function testTransformWithEmptyOmittedData(): void
    {
        $relationship = $this->createRelationship()
            ->omitDataWhenNotIncluded();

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
            [],
            $relationshipObject
        );
    }

    public function testTransformWithEmptyOmittedDataWhenRelationship(): void
    {
        $relationship = $this->createRelationship()
            ->omitDataWhenNotIncluded();

        $relationshipObject = $relationship->transform(
            new ResourceTransformation(
                new StubResource(),
                [],
                "",
                new StubJsonApiRequest(),
                "",
                "dummy",
                "dummy",
                new DefaultExceptionFactory()
            ),
            new ResourceTransformer(),
            new DummyData(),
            []
        );

        $this->assertEquals(
            [
                "data" => [],
            ],
            $relationshipObject
        );
    }

    private function createRelationship(): FakeRelationship
    {
        return new FakeRelationship();
    }
}
