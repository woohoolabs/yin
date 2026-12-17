<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\Examples\Book;

use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\Examples\Book\Action\CreateBookAction;
use WoohooLabs\Yin\Examples\Book\Action\UpdateBookAction;
use WoohooLabs\Yin\Examples\Book\Action\UpdateBookRelationshipAction;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentifierTypeMissing;
use WoohooLabs\Yin\JsonApi\JsonApi;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;

use function json_decode;

use const JSON_THROW_ON_ERROR;

final class BookRequestTest extends TestCase
{
    public function testCreateBookWithAuthors(): void
    {
        $api = $this->createApi("POST", <<<'JSON'
            {
                "data": {
                    "type": "books",
                    "attributes": {"title": "Microservices", "pages": 282},
                    "relationships": {"authors": {"data": [{"type": "authors", "id": "102"}]}}
                }
            }
            JSON);
        $response = (new CreateBookAction())($api);
        $body = json_decode((string) $response->getBody(), false, 512, JSON_THROW_ON_ERROR);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame("books", $body->data->type);
        self::assertNotSame("", $body->data->id);
        self::assertSame("Microservices", $body->data->attributes->title);
        self::assertSame(282, $body->data->attributes->pages);
        self::assertSame("102", $body->data->relationships->authors->data[0]->id);
        self::assertSame("Sam Newman", $body->included[0]->attributes->name);
    }

    public function testCreateRequiresTitleEvenWhenRouteHasTitle(): void
    {
        $api = $this->createApi("POST", '{"data":{"type":"books","attributes":{}}}');
        $api->setRequest($api->request->withAttribute("title", "Route title"));

        $this->expectException(RequestBodyInvalidJsonApi::class);
        (new CreateBookAction())($api);
    }

    public function testPatchPreservesOmittedTitle(): void
    {
        $api = $this->createApi("PATCH", '{"data":{"type":"books","id":"1","attributes":{"pages":300}}}');
        $response = (new UpdateBookAction())($api);
        $body = json_decode((string) $response->getBody(), false, 512, JSON_THROW_ON_ERROR);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame("Building Microservices", $body->data->attributes->title);
        self::assertSame(300, $body->data->attributes->pages);
    }

    public function testPatchRejectsExplicitNullTitleAndInvalidPageCount(): void
    {
        $api = $this->createApi("PATCH", '{"data":{"type":"books","id":"1","attributes":{"title":null,"pages":"300"}}}');
        try {
            (new UpdateBookAction())($api);
            self::fail("Invalid attributes were accepted");
        } catch (RequestBodyInvalidJsonApi $exception) {
            $errors = $exception->getErrorDocument()->getErrors();
            self::assertSame("/data/attributes/title", $errors[0]->getSource()?->getPointer());
            self::assertSame("/data/attributes/pages", $errors[1]->getSource()?->getPointer());
        }
    }

    public function testEmptyListClearsAuthors(): void
    {
        $api = $this->createApi("PATCH", '{"data":[]}');
        $response = (new UpdateBookRelationshipAction())($api);
        $body = json_decode((string) $response->getBody(), false, 512, JSON_THROW_ON_ERROR);

        self::assertSame([], $body->data->relationships->authors->data);
    }

    public function testEmptyObjectCannotClearAuthors(): void
    {
        $api = $this->createApi("PATCH", '{"data":{}}');

        $this->expectException(ResourceIdentifierTypeMissing::class);
        (new UpdateBookRelationshipAction())($api);
    }

    private function createApi(string $method, string $json): JsonApi
    {
        $request = (new ServerRequest())
            ->withMethod($method)
            ->withParsedBody([])
            ->withAttribute("id", "1")
            ->withAttribute("rel", "authors")
            ->withBody((new StreamFactory())->createStream($json));

        return new JsonApi(new JsonApiRequest($request, new DefaultExceptionFactory()), new ResponseFactory());
    }
}
