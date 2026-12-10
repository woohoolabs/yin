<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Response;

use Laminas\Diactoros\Response;
use Laminas\Diactoros\ResponseFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Response\Responder;
use WoohooLabs\Yin\JsonApi\Schema\Data\SingleResourceData;
use WoohooLabs\Yin\JsonApi\Schema\Document\ErrorDocument;
use WoohooLabs\Yin\JsonApi\Schema\Document\MetaDocument;
use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\JsonApiObject;
use WoohooLabs\Yin\JsonApi\Schema\Link\DocumentLinks;
use WoohooLabs\Yin\JsonApi\Schema\Link\Link;
use WoohooLabs\Yin\JsonApi\Schema\Link\LinkObject;
use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;
use WoohooLabs\Yin\JsonApi\Serializer\JsonSerializer;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResourceDocument;

use function json_decode;

class ResponderTest extends TestCase
{
    public function testOk(): void
    {
        $response = $this->createResponder()->ok(new StubResourceDocument(), []);

        $statusCode = $response->getStatusCode();

        $this->assertSame(200, $statusCode);
    }

    public function testReusingAResponderCreatesIndependentResponseBodies(): void
    {
        $responder = $this->createResponder();
        $first = $responder->genericError(new ErrorDocument(), 400, ["description" => "first response"]);
        $firstBody = (string) $first->getBody();

        $second = $responder->genericError(new ErrorDocument(), 409);
        $empty = $responder->noContent();

        self::assertNotSame($first->getBody(), $second->getBody());
        self::assertSame($firstBody, (string) $first->getBody());
        self::assertSame('{"errors":[]}', (string) $second->getBody());
        self::assertSame("", (string) $empty->getBody());
        self::assertSame(409, $second->getStatusCode());
    }

    public function testOkWithoutLinks(): void
    {
        $response = $this->createResponder()->ok(
            new StubResourceDocument(),
            []
        );

        $contentType = $response->getHeaderLine("content-type");

        $this->assertSame("application/vnd.api+json", $contentType);
    }

    public function testOkWithLinksWithoutProfiles(): void
    {
        $response = $this->createResponder()->ok(
            new StubResourceDocument(
                null,
                [],
                DocumentLinks::createWithoutBaseUri()
            ),
            []
        );

        $contentType = $response->getHeaderLine("content-type");

        $this->assertSame("application/vnd.api+json", $contentType);
    }

    public function testNokWithProfiles(): void
    {
        $response = $this->createResponder()->ok(
            new StubResourceDocument(
                null,
                [],
                DocumentLinks::createWithoutBaseUri()
                    ->addProfile(new Link("https://example.com/profiles/last-modified"))
                    ->addProfile(new Link("https://example.com/profiles/created"))
            ),
            []
        );

        $contentType = $response->getHeaderLine("content-type");

        $this->assertSame(
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"',
            $contentType
        );
    }

    public function testDocumentResponsesVaryByAccept(): void
    {
        foreach (["" => "Accept", "Origin" => "Origin,Accept", "Origin, aCcEpT" => "Origin, aCcEpT", "*" => "*"] as $existing => $expected) {
            $prototype = new Response();
            if ($existing !== "") {
                $prototype = $prototype->withHeader("Vary", $existing);
            }

            $factory = self::createStub(ResponseFactoryInterface::class);
            $factory->method("createResponse")->willReturn($prototype);
            $responder = Responder::create(new StubJsonApiRequest(), $factory, new DefaultExceptionFactory(), new JsonSerializer());
            $response = $responder->ok(new StubResourceDocument(), []);

            self::assertSame($expected, $response->getHeaderLine("Vary"));
        }
    }

    public function testEmptyMetaDocumentSerializesAMetaObject(): void
    {
        $response = $this->createResponder()->okWithMeta(new StubResourceDocument(), []);

        self::assertSame('{"meta":{}}', (string) $response->getBody());
    }

    public function testEmptyErrorDocumentSerializesAnErrorsArray(): void
    {
        $response = $this->createResponder()->genericError(new ErrorDocument());

        self::assertSame('{"errors":[]}', (string) $response->getBody());
    }

    public function testStandaloneMetaDocumentOmitsData(): void
    {
        $response = $this->createResponder()->okWithMeta(new MetaDocument(["count" => 42]));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{"meta":{"count":42}}', (string) $response->getBody());
    }

    public function testEmptyAndNumericMetadataSerializeAsObjects(): void
    {
        $responder = $this->createResponder();
        self::assertSame('{"meta":{}}', (string) $responder->okWithMeta(new MetaDocument())->getBody());
        self::assertSame('{"meta":{"0":"value"}}', (string) $responder->okWithMeta(new MetaDocument(["value"]))->getBody());
    }

    public function testCreatedMetaDocumentIncludesLinksVersionAndAdditionalMetadata(): void
    {
        $links = DocumentLinks::createWithBaseUri("https://example.com", ["self" => new Link("/jobs/1")]);
        $document = new MetaDocument(["count" => 1], $links, new JsonApiObject("1.1"));

        $response = $this->createResponder()->createdWithMeta($document, additionalMeta: ["count" => 2]);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame("https://example.com/jobs/1", $response->getHeaderLine("Location"));
        self::assertSame([
            "jsonapi" => ["version" => "1.1"],
            "meta" => ["count" => 2],
            "links" => ["self" => "https://example.com/jobs/1"],
        ], json_decode((string) $response->getBody(), true));
    }

    public function testMetaResponseCanReadTheDomainObjectFromAResourceDocument(): void
    {
        $document = new class extends StubResourceDocument {
            public function getMeta(): array
            {
                return ["count" => $this->getObject()];
            }
        };

        $response = $this->createResponder()->okWithMeta($document, 42);

        self::assertSame('{"meta":{"count":42}}', (string) $response->getBody());
    }

    public function testOkWithMeta(): void
    {
        $response = $this->createResponder()->okWithMeta(new StubResourceDocument(null, ["abc" => "def"]), []);

        $statusCode = $response->getStatusCode();
        $meta = json_decode($response->getBody()->__toString(), true)["meta"];

        $this->assertSame(200, $statusCode);
        $this->assertEquals("def", $meta["abc"]);
    }

    public function testOkWithRelationship(): void
    {
        $response = $this->createResponder()->okWithRelationship("", new StubResourceDocument(), []);

        $statusCode = $response->getStatusCode();

        $this->assertSame(200, $statusCode);
    }

    public function testCreated(): void
    {
        $response = $this->createResponder()->created(new StubResourceDocument(), []);

        $statusCode = $response->getStatusCode();
        $body = json_decode($response->getBody()->__toString(), true);

        $this->assertSame(201, $statusCode);
        $this->assertArrayHasKey("data", $body);
    }

    public function testCreatedWithLinks(): void
    {
        $response = $this->createResponder()->created(
            new StubResourceDocument(
                null,
                [],
                new DocumentLinks("", ["self" => new Link("https://example.com/users")])
            ),
            []
        );

        $location = $response->getHeader("location");

        $this->assertEquals(["https://example.com/users"], $location);
    }

    public function testCreatedLocationUsesTheSelfLinksBaseUri(): void
    {
        $links = DocumentLinks::createWithBaseUri("https://example.com/api", ["self" => new Link("/users/1")]);
        $response = $this->createResponder()->created(new StubResourceDocument(null, [], $links), []);

        self::assertSame("https://example.com/api/users/1", $response->getHeaderLine("Location"));
        self::assertSame($response->getHeaderLine("Location"), json_decode((string) $response->getBody(), true)["links"]["self"]);
    }

    public function testCreatedLocationMatchesTheResourceSelfLink(): void
    {
        $documentLinks = DocumentLinks::createWithoutBaseUri()->setSelf(new Link("/items"));

        foreach ([new Link("/items/1"), new LinkObject("/items/1", ["language" => "en"])] as $self) {
            $links = ResourceLinks::createWithBaseUri("https://api.example.com", $self);
            $data = (new SingleResourceData())->addPrimaryResource(["type" => "items", "id" => "1", "links" => $links->transform()]);
            $response = $this->createResponder()->created(new StubResourceDocument(links: $documentLinks, data: $data), []);
            $body = json_decode((string) $response->getBody(), true);

            self::assertSame("/items", $body["links"]["self"]);
            self::assertSame("https://api.example.com/items/1", $response->getHeaderLine("Location"));
            self::assertSame($response->getHeaderLine("Location"), $body["data"]["links"]["self"]["href"] ?? $body["data"]["links"]["self"]);
        }
    }

    public function testCreatedOmitsLocationForAnExplicitNullResourceSelfLink(): void
    {
        $documentLinks = DocumentLinks::createWithoutBaseUri()->setSelf(new Link("/items"));
        $data = (new SingleResourceData())->addPrimaryResource(["type" => "items", "id" => "1", "links" => ["self" => null]]);
        $response = $this->createResponder()->created(new StubResourceDocument(links: $documentLinks, data: $data), []);

        self::assertFalse($response->hasHeader("Location"));
    }

    public function testCreatedWithMeta(): void
    {
        $response = $this->createResponder()->createdWithMeta(
            new StubResourceDocument(
                null,
                [],
                new DocumentLinks("", ["self" => new Link("https://example.com/users")])
            ),
            []
        );

        $statusCode = $response->getStatusCode();
        $location = $response->getHeader("location");
        $body = json_decode($response->getBody()->__toString(), true);

        $this->assertSame(201, $statusCode);
        $this->assertEquals(["https://example.com/users"], $location);
        $this->assertArrayHasKey("links", $body);
        $this->assertArrayNotHasKey("data", $body);
    }

    public function testCreatedWithRelationship(): void
    {
        $response = $this->createResponder()->createdWithRelationship("", new StubResourceDocument(), []);

        $statusCode = $response->getStatusCode();

        $this->assertSame(201, $statusCode);
    }

    public function testAccepted(): void
    {
        $response = $this->createResponder()->accepted();

        $statusCode = $response->getStatusCode();

        $this->assertSame(202, $statusCode);
    }

    public function testNoContent(): void
    {
        $response = $this->createResponder()->noContent();

        $statusCode = $response->getStatusCode();

        $this->assertSame(204, $statusCode);
    }

    public function testForbidden(): void
    {
        $response = $this->createResponder()->forbidden(new ErrorDocument());

        $statusCode = $response->getStatusCode();

        $this->assertSame(403, $statusCode);
    }

    public function testNotFound(): void
    {
        $response = $this->createResponder()->notFound(new ErrorDocument());

        $statusCode = $response->getStatusCode();

        $this->assertSame(404, $statusCode);
    }

    public function testNotFoundWithProfiles(): void
    {
        $response = $this->createResponder()->notFound(
            ErrorDocument::create()
                ->setLinks(
                    DocumentLinks::createWithoutBaseUri()
                        ->addProfile(new Link("https://example.com/profiles/last-modified"))
                        ->addProfile(new Link("https://example.com/profiles/created"))
                )
        );

        $contentType = $response->getHeaderLine("content-type");

        $this->assertSame(
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"',
            $contentType
        );
    }

    public function testConflict(): void
    {
        $response = $this->createResponder()->conflict(new ErrorDocument());

        $statusCode = $response->getStatusCode();

        $this->assertSame(409, $statusCode);
    }

    public function testGenericSuccess(): void
    {
        $response = $this->createResponder()->genericSuccess(201);

        $statusCode = $response->getStatusCode();

        $this->assertSame(201, $statusCode);
    }

    public function testGenericError(): void
    {
        $response = $this->createResponder()->genericError(
            new ErrorDocument([new Error(), new Error()]),
            418
        );

        $statusCode = $response->getStatusCode();
        $errors = json_decode($response->getBody()->__toString(), true)["errors"];

        $this->assertSame(418, $statusCode);
        $this->assertCount(2, $errors);
    }

    private function createResponder(): Responder
    {
        return Responder::create(
            new StubJsonApiRequest(),
            new ResponseFactory(),
            new DefaultExceptionFactory(),
            new JsonSerializer()
        );
    }
}
