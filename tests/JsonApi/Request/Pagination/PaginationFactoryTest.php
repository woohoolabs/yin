<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Request\Pagination\CursorBasedPagination;
use WoohooLabs\Yin\JsonApi\Request\Pagination\FixedCursorBasedPagination;
use WoohooLabs\Yin\JsonApi\Request\Pagination\FixedPageBasedPagination;
use WoohooLabs\Yin\JsonApi\Request\Pagination\OffsetBasedPagination;
use WoohooLabs\Yin\JsonApi\Request\Pagination\PageBasedPagination;
use WoohooLabs\Yin\JsonApi\Request\Pagination\PaginationFactory;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

class PaginationFactoryTest extends TestCase
{
    public function testCreateFixedPageBasedPagination(): void
    {
        $paginationFactory = $this->createPaginationFactoryFromRequestQueryParams(
            [
                "page" => ["number" => 1],
            ]
        );

        $pagination = $paginationFactory->createFixedPageBasedPagination();

        $this->assertEquals(new FixedPageBasedPagination(1), $pagination);
    }

    public function testCreatePageBasedPagination(): void
    {
        $paginationFactory = $this->createPaginationFactoryFromRequestQueryParams(
            [
                "page" => ["number" => 1, "size" => 10],
            ]
        );

        $pagination = $paginationFactory->createPageBasedPagination();

        $this->assertEquals(new PageBasedPagination(1, 10), $pagination);
    }

    public function testCreateOffsetBasedPagination(): void
    {
        $paginationFactory = $this->createPaginationFactoryFromRequestQueryParams(
            [
                "page" => ["offset" => 1, "limit" => 10],
            ]
        );

        $pagination = $paginationFactory->createOffsetBasedPagination();

        $this->assertEquals(new OffsetBasedPagination(1, 10), $pagination);
    }

    public function testCreateCursorBasedPagination(): void
    {
        $paginationFactory = $this->createPaginationFactoryFromRequestQueryParams(
            [
                "page" => ["cursor" => "abc", "size" => 10],
            ]
        );

        $pagination = $paginationFactory->createCursorBasedPagination();

        $this->assertEquals(new CursorBasedPagination("abc", 10), $pagination);
    }

    public function testCreateFixedCursorBasedPagination(): void
    {
        $paginationFactory = $this->createPaginationFactoryFromRequestQueryParams(
            [
                "page" => ["cursor" => "abc"],
            ]
        );

        $pagination = $paginationFactory->createFixedCursorBasedPagination();

        $this->assertEquals(new FixedCursorBasedPagination("abc"), $pagination);
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function createPaginationFactoryFromRequestQueryParams(array $queryParams): PaginationFactory
    {
        return new PaginationFactory($this->createRequestWithQueryParams($queryParams));
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function createRequestWithQueryParams(array $queryParams): JsonApiRequest
    {
        $psrRequest = new ServerRequest();
        $psrRequest = $psrRequest->withQueryParams($queryParams);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }
}
