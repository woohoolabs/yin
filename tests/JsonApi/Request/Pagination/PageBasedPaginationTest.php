<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\PageBasedPagination;

class PageBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = PageBasedPagination::fromPaginationQueryParams(["number" => 1, "size" => "10"]);

        $this->assertSame(1, $pagination->getPage());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testFromPaginationQueryParamsWhenMissing(): void
    {
        $pagination = PageBasedPagination::fromPaginationQueryParams([], 1, 10);

        $this->assertSame(1, $pagination->getPage());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testFromPaginationQueryParamsWhenEmpty(): void
    {
        $pagination = PageBasedPagination::fromPaginationQueryParams(["number" => "", "size" => ""], 1, 10);

        $this->assertSame(1, $pagination->getPage());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testFromPaginationQueryParamsWhenZero(): void
    {
        $pagination = PageBasedPagination::fromPaginationQueryParams(["number" => "0", "size" => "0"], 1, 10);

        $this->assertSame(0, $pagination->getPage());
        $this->assertSame(0, $pagination->getSize());
    }

    public function testFromPaginationQueryParamsWhenNonNumeric(): void
    {
        $pagination = PageBasedPagination::fromPaginationQueryParams(["number" => "abc", "size" => "abc"], 1, 10);

        $this->assertSame(1, $pagination->getPage());
        $this->assertSame(10, $pagination->getSize());
    }

    public function testGetPage(): void
    {
        $pagination = $this->createPagination(1, 10);

        $page = $pagination->getPage();

        $this->assertSame(1, $page);
    }

    public function testGetSizeTest(): void
    {
        $pagination = $this->createPagination(1, 10);

        $size = $pagination->getSize();

        $this->assertSame(10, $size);
    }

    public function testGetPaginationQueryString(): void
    {
        $queryString = PageBasedPagination::getPaginationQueryString(1, 10);

        $this->assertSame("page%5Bnumber%5D=1&page%5Bsize%5D=10", $queryString);
    }

    private function createPagination(int $page, int $size): PageBasedPagination
    {
        return new PageBasedPagination($page, $size);
    }
}
