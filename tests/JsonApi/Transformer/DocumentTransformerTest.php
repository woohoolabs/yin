<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Transformer;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Data\DataInterface;
use WoohooLabs\Yin\JsonApi\Schema\Data\SingleResourceData;
use WoohooLabs\Yin\JsonApi\Schema\Document\ErrorDocumentInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\ResourceDocumentInterface;
use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\JsonApiObject;
use WoohooLabs\Yin\JsonApi\Schema\Link\DocumentLinks;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;
use WoohooLabs\Yin\JsonApi\Transformer\DocumentTransformer;
use WoohooLabs\Yin\JsonApi\Transformer\ErrorDocumentTransformation;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceDocumentTransformation;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubErrorDocument;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResourceDocument;

class DocumentTransformerTest extends TestCase
{
    public function testTransformMetaDocumentWithoutJsonApiObject(): void
    {
        $document = $this->createDocument(null);

        $transformedDocument = $this->toMetaDocument($document, []);

        $this->assertEquals(
            ["meta" => new stdClass()],
            $transformedDocument
        );
    }

    public function testTransformMetaDocumentWithJsonApiObject(): void
    {
        $document = $this->createDocument(new JsonApiObject("1.0"));

        $transformedDocument = $this->toMetaDocument($document, []);

        $this->assertEquals(
            [
                "jsonapi" => [
                    "version" => "1.0",
                ],
                "meta" => new stdClass(),
            ],
            $transformedDocument
        );
    }

    public function testTransformMetaDocumentWithMeta(): void
    {
        $document = $this->createDocument(null, ["abc" => "def"]);

        $transformedDocument = $this->toMetaDocument($document, []);

        $this->assertEquals(
            [
                "meta" => [
                    "abc" => "def",
                ],
            ],
            $transformedDocument
        );
    }

    public function testTransformMetaDocumentWithEmptyLinks(): void
    {
        $document = $this->createDocument(null, [], new DocumentLinks());

        $transformedDocument = $this->toMetaDocument($document, []);

        $this->assertEquals(
            [
                "links" => [],
                "meta" => new stdClass(),
            ],
            $transformedDocument
        );
    }

    public function testTransformResourceDocumentWithEmptyData(): void
    {
        $document = $this->createDocument(null, [], null, new SingleResourceData());

        $transformedDocument = $this->toResourceDocument($document, []);

        $this->assertEquals(
            [
                "data" => null,
            ],
            $transformedDocument
        );
    }

    public function testExplicitEmptyIncludeReturnsAnEmptyIncludedArray(): void
    {
        $resource = $this->createDocument(null, [], null, new SingleResourceData());
        $relationship = $this->createDocument(null, [], null, new SingleResourceData(), ["data" => []]);
        $request = new StubJsonApiRequest(["include" => ""]);

        self::assertSame(["data" => null, "included" => []], $this->toResourceDocument($resource, [], $request));
        self::assertSame(["data" => [], "included" => []], $this->toRelationshipDocument($relationship, [], $request));
    }

    public function testTransformResourceDocumentWithEmptyIncluded(): void
    {
        $document = $this->createDocument(null, [], null, new SingleResourceData());

        $transformedDocument = $this->toResourceDocument($document, [], new StubJsonApiRequest(["include" => "animal"]));

        $this->assertEquals(
            [
                "data" => null,
                "included" => [],
            ],
            $transformedDocument
        );
    }

    public function testTransformRelationshipDocumentWithEmptyIncluded(): void
    {
        $document = $this->createDocument(
            null,
            [],
            null,
            new SingleResourceData(),
            [
                "data" => [],
            ]
        );

        $transformedDocument = $this->toRelationshipDocument($document, [], new StubJsonApiRequest(["include" => "animal"]));

        $this->assertEquals(
            [
                "data" => [],
                "included" => [],
            ],
            $transformedDocument
        );
    }

    public function testTransformRelationshipDocumentWithIncluded(): void
    {
        $document = $this->createDocument(
            null,
            [],
            null,
            (new SingleResourceData())
                ->setIncludedResources(
                    [
                        [
                            "type" => "user",
                            "id" => "2",
                        ],
                        [
                            "type" => "user",
                            "id" => "3",
                        ],
                    ]
                )
        );

        $transformedDocument = $this->toRelationshipDocument($document, []);

        $this->assertEquals(
            [
                "included" => [
                    [
                        "type" => "user",
                        "id" => "2",
                    ],
                    [
                        "type" => "user",
                        "id" => "3",
                    ],
                ],
            ],
            $transformedDocument
        );
    }

    public function testTransformRelationshipDocumentByIncludedQueryParam(): void
    {
        $document = $this->createDocument();

        $transformedDocument = $this->toRelationshipDocument($document, [], new StubJsonApiRequest(["include" => "animal"]));

        $this->assertEquals(
            [
                "included" => [],
            ],
            $transformedDocument
        );
    }

    public function testTransformErrorDocumentWithoutJsonApiObject(): void
    {
        $document = $this->createErrorDocument(null);

        $transformedDocument = $this->toErrorDocument($document);

        $this->assertEquals(
            ["errors" => []],
            $transformedDocument
        );
    }

    public function testTransformErrorDocumentWithJsonApiObject(): void
    {
        $document = $this->createErrorDocument(new JsonApiObject(""));

        $transformedDocument = $this->toErrorDocument($document);

        $this->assertEquals(
            [
                "errors" => [],
                "jsonapi" => [],
            ],
            $transformedDocument
        );
    }

    public function testTransformErrorDocumentWithMeta(): void
    {
        $document = $this->createErrorDocument(null, ["abc" => "def"]);

        $transformedDocument = $this->toErrorDocument($document);

        $this->assertEquals(
            [
                "errors" => [],
                "meta" => [
                    "abc" => "def",
                ],
            ],
            $transformedDocument
        );
    }

    public function testTransformErrorDocumentWithLinks(): void
    {
        $document = $this->createErrorDocument(null, [], new DocumentLinks());

        $transformedDocument = $this->toErrorDocument($document);

        $this->assertEquals(
            [
                "errors" => [],
                "links" => [],
            ],
            $transformedDocument
        );
    }

    public function testTransformErrorDocumentWithErrors(): void
    {
        $document = $this->createErrorDocument(null, [], null, [new Error(), new Error()]);

        $transformedDocument = $this->toErrorDocument($document);

        $this->assertEquals(
            [
                "errors" => [
                    [],
                    [],
                ],
            ],
            $transformedDocument
        );
    }

    /**
     * @param mixed $object
     * @return array<string, mixed>
     */
    private function toMetaDocument(
        ResourceDocumentInterface $document,
        $object,
        ?JsonApiRequestInterface $request = null,
        string $requestedRelationshipName = ""
    ): array {
        $transformation = new ResourceDocumentTransformation(
            $document,
            $object,
            $request ?? new JsonApiRequest(
                new ServerRequest(),
                new DefaultExceptionFactory(),
                new JsonDeserializer()
            ),
            "",
            $requestedRelationshipName,
            [],
            new DefaultExceptionFactory()
        );

        $transformer = new DocumentTransformer();

        return $transformer->transformMetaDocument($transformation)->result;
    }

    /**
     * @param mixed $object
     * @return array<string, mixed>
     */
    private function toResourceDocument(
        ResourceDocumentInterface $document,
        $object,
        ?JsonApiRequestInterface $request = null,
        string $requestedRelationshipName = ""
    ): array {
        $transformation = new ResourceDocumentTransformation(
            $document,
            $object,
            $request ?? new JsonApiRequest(
                new ServerRequest(),
                new DefaultExceptionFactory(),
                new JsonDeserializer()
            ),
            "",
            $requestedRelationshipName,
            [],
            new DefaultExceptionFactory()
        );

        $transformer = new DocumentTransformer();

        return $transformer->transformResourceDocument($transformation)->result;
    }

    /**
     * @param mixed $object
     * @return array<string, mixed>
     */
    private function toRelationshipDocument(
        ResourceDocumentInterface $document,
        $object,
        ?JsonApiRequestInterface $request = null,
        string $requestedRelationshipName = ""
    ): array {
        $transformation = new ResourceDocumentTransformation(
            $document,
            $object,
            $request ?? new JsonApiRequest(
                new ServerRequest(),
                new DefaultExceptionFactory(),
                new JsonDeserializer()
            ),
            "",
            $requestedRelationshipName,
            [],
            new DefaultExceptionFactory()
        );

        $transformer = new DocumentTransformer();

        return $transformer->transformRelationshipDocument($transformation)->result;
    }

    /**
     * @return array<string, mixed>
     */
    private function toErrorDocument(ErrorDocumentInterface $document, ?JsonApiRequestInterface $request = null): array
    {
        $transformation = new ErrorDocumentTransformation(
            $document,
            $request ?? new JsonApiRequest(
                new ServerRequest(),
                new DefaultExceptionFactory(),
                new JsonDeserializer()
            ),
            [],
            new DefaultExceptionFactory()
        );

        $transformer = new DocumentTransformer();

        return $transformer->transformErrorDocument($transformation)->result;
    }

    /**
     * @param array<mixed> $meta
     * @param array<string, mixed> $relationshipResponseContent
     */
    private function createDocument(
        ?JsonApiObject $jsonApi = null,
        array $meta = [],
        ?DocumentLinks $links = null,
        ?DataInterface $data = null,
        array $relationshipResponseContent = []
    ): ResourceDocumentInterface {
        return new StubResourceDocument(
            $jsonApi,
            $meta,
            $links,
            $data,
            $relationshipResponseContent
        );
    }

    /**
     * @param Error[] $errors
     * @param array<mixed> $meta
     */
    private function createErrorDocument(
        ?JsonApiObject $jsonApi = null,
        array $meta = [],
        ?DocumentLinks $links = null,
        array $errors = []
    ): ErrorDocumentInterface {
        return new StubErrorDocument($jsonApi, $meta, $links, $errors);
    }
}
