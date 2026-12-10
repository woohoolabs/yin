<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\FixedCursorBasedPagination;

class FixedCursorBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams(["cursor" => "abc"]);

        $this->assertEquals("abc", $pagination->getCursor());
    }

    public function testFromMissingPaginationQueryParams(): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams([], "abc");

        $this->assertEquals("abc", $pagination->getCursor());
    }

    public function testFromEmptyPaginationQueryParams(): void
    {
        $pagination = FixedCursorBasedPagination::fromPaginationQueryParams(["cursor" => ""], "abc");

        $this->assertEquals("", $pagination->getCursor());
    }

    public function testGetCursor(): void
    {
        $pagination = $this->createPagination("abc");

        $cursor = $pagination->getCursor();

        $this->assertEquals("abc", $cursor);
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
