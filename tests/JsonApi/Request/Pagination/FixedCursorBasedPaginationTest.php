<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\FixedCursorBasedPagination;

class FixedCursorBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams(["cursor" => "abc"]);

        $this->assertSame("abc", $pagination->getCursor());
    }

    /** @param string|int|array{id: int} $defaultCursor */
    #[TestWith(["abc"])]
    #[TestWith([0])]
    #[TestWith([["id" => 1]])]
    public function testFromMissingPaginationQueryParams(string|int|array $defaultCursor): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams([], $defaultCursor);

        $this->assertSame($defaultCursor, $pagination->getCursor());
    }

    public function testFromEmptyPaginationQueryParams(): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams(["cursor" => ""], "abc");

        $this->assertSame("", $pagination->getCursor());
    }

    public function testGetCursor(): void
    {
        $pagination = $this->createPagination("abc");

        $cursor = $pagination->getCursor();

        $this->assertSame("abc", $cursor);
    }

    public function testGetPaginationQueryString(): void
    {
        $queryString = FixedCursorBasedPagination::getPaginationQueryString("abc");

        $this->assertSame("page%5Bcursor%5D=abc", $queryString);
    }

    private function createPagination(string $cursor): FixedCursorBasedPagination
    {
        return new FixedCursorBasedPagination($cursor);
    }
}
