<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\Examples;

use Laminas\Diactoros\ResponseFactory;
use PHPUnit\Framework\TestCase;
use TypeError;
use WoohooLabs\Yin\Examples\Book\JsonApi\Document\BookDocument;
use WoohooLabs\Yin\Examples\Book\JsonApi\Resource\AuthorResource;
use WoohooLabs\Yin\Examples\Book\JsonApi\Resource\BookResource;
use WoohooLabs\Yin\Examples\Book\JsonApi\Resource\PublisherResource;
use WoohooLabs\Yin\Examples\Book\JsonApi\Resource\RepresentativeResource;
use WoohooLabs\Yin\Examples\Book\Repository\BookRepository;
use WoohooLabs\Yin\JsonApi\JsonApi;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;

use function json_decode;

use const JSON_THROW_ON_ERROR;

final class BookDocumentTest extends TestCase
{
    public function testResourceRequiresAnInitializedDocument(): void
    {
        $document = $this->createDocument();

        $this->expectException(TypeError::class);
        $document->getResource();
    }

    public function testRespondWithBookAttributes(): void
    {
        $book = BookRepository::getBook(1);
        self::assertNotNull($book);
        $api = new JsonApi(StubJsonApiRequest::create(), new ResponseFactory());
        $response = $api->respond()->ok($this->createDocument(), $book);
        $document = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame("1", $document["data"]["id"]);
        self::assertSame($book["title"], $document["data"]["attributes"]["title"]);
        self::assertSame($book["hard_cover"], $document["data"]["attributes"]["hardCover"]);
    }

    private function createDocument(): BookDocument
    {
        return new BookDocument(new BookResource(new AuthorResource(), new PublisherResource(new RepresentativeResource())));
    }
}
