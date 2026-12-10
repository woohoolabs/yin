<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\OffsetBasedPagination;

class OffsetBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = OffsetBasedPagination::fromPaginationQueryParams(["offset" => 1, "limit" => 10]);

        $this->assertSame(1, $pagination->getOffset());
        $this->assertSame(10, $pagination->getLimit());
    }

    public function testFromPaginationQueryParamsWhenMissing(): void
    {
        $pagination = OffsetBasedPagination::fromPaginationQueryParams([], 1, 10);

        $this->assertSame(1, $pagination->getOffset());
        $this->assertSame(10, $pagination->getLimit());
    }

    public function testFromPaginationQueryParamsWhenEmpty(): void
    {
        $pagination = OffsetBasedPagination::fromPaginationQueryParams(["offset" => "", "limit" => ""], 1, 10);

        $this->assertSame(1, $pagination->getOffset());
        $this->assertSame(10, $pagination->getLimit());
    }

    public function testFromPaginationQueryParamsWhenZero(): void
    {
        $pagination = OffsetBasedPagination::fromPaginationQueryParams(["offset" => "0", "limit" => "0"], 1, 10);

        $this->assertSame(0, $pagination->getOffset());
        $this->assertSame(0, $pagination->getLimit());
    }

    public function testFromPaginationQueryParamsWhenNonNumeric(): void
    {
        $pagination = OffsetBasedPagination::fromPaginationQueryParams(["offset" => "abc", "limit" => "abc"], 1, 10);

        $this->assertSame(1, $pagination->getOffset());
        $this->assertSame(10, $pagination->getLimit());
    }

    public function testGetOffset(): void
    {
        $pagination = $this->createPagination(1, 10);

        $offset = $pagination->getOffset();

        $this->assertSame(1, $offset);
    }

    public function testGetLimit(): void
    {
        $pagination = $this->createPagination(1, 10);

        $limit = $pagination->getLimit();

        $this->assertSame(10, $limit);
    }

    public function testGetPaginationQueryString(): void
    {
        $queryString = OffsetBasedPagination::getPaginationQueryString(1, 10);

        $this->assertSame("page%5Boffset%5D=1&page%5Blimit%5D=10", $queryString);
    }

    private function createPagination(int $offset, int $limit): OffsetBasedPagination
    {
        return new OffsetBasedPagination($offset, $limit);
    }
}
