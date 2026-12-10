<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\CursorBasedPagination;

class CursorBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = CursorBasedPagination::fromPaginationQueryParams(["cursor" => "abc", "size" => "10"]);

        $this->assertSame("abc", $pagination->getCursor());
        $this->assertSame(10, $pagination->getSize());
    }

    /** @param string|int|array{id: int} $defaultCursor */
    #[TestWith(["abc"])]
    #[TestWith([0])]
    #[TestWith([["id" => 1]])]
    public function testFromMissingPaginationQueryParams(string|int|array $defaultCursor): void
    {
        $pagination = CursorBasedPagination::fromPaginationQueryParams([], $defaultCursor, 10);

        $this->assertSame($defaultCursor, $pagination->getCursor());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testFromEmptyPaginationQueryParams(): void
    {
        $pagination = CursorBasedPagination::fromPaginationQueryParams(["cursor" => "", "size" => ""], "abc", 10);

        $this->assertSame("", $pagination->getCursor());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testGetCursor(): void
    {
        $pagination = $this->createPagination("abc", 10);

        $cursor = $pagination->getCursor();
        $size = $pagination->getSize();

        $this->assertSame("abc", $cursor);
        $this->assertSame(10, $size);
    }

    public function testGetPaginationQueryString(): void
    {
        $queryString = CursorBasedPagination::getPaginationQueryString("abc", 10);

        $this->assertSame("page%5Bcursor%5D=abc&page%5Bsize%5D=10", $queryString);
    }

    private function createPagination(string $cursor, int $page = 0): CursorBasedPagination
    {
        return new CursorBasedPagination($cursor, $page);
    }
}
