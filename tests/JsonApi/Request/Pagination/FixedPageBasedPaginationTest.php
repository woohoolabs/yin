<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Request\Pagination\FixedPageBasedPagination;

class FixedPageBasedPaginationTest extends TestCase
{
    public function testFromPaginationQueryParams(): void
    {
        $pagination = FixedPageBasedPagination::fromPaginationQueryParams(["number" => 1]);

        $this->assertSame(1, $pagination->getPage());
    }

    public function testFromPaginationQueryParamsWhenMissing(): void
    {
        $pagination = FixedPageBasedPagination::fromPaginationQueryParams([], 1);

        $this->assertSame(1, $pagination->getPage());
    }

    public function testFromPaginationQueryParamsWhenEmpty(): void
    {
        $pagination = FixedPageBasedPagination::fromPaginationQueryParams(["number" => ""], 1);

        $this->assertSame(1, $pagination->getPage());
    }

    public function testFromPaginationQueryParamsWhenZero(): void
    {
        $pagination = FixedPageBasedPagination::fromPaginationQueryParams(["number" => "0"], 1);

        $this->assertSame(0, $pagination->getPage());
    }

    public function testFromPaginationQueryParamsWhenNonNumeric(): void
    {
        $pagination = FixedPageBasedPagination::fromPaginationQueryParams(["number" => "abc"], 1);

        $this->assertSame(1, $pagination->getPage());
    }

    public function testGetPage(): void
    {
        $pagination = $this->createPagination(1);

        $page = $pagination->getPage();

        $this->assertSame(1, $page);
    }

    public function testGetPaginationQueryString(): void
    {
        $queryString = FixedPageBasedPagination::getPaginationQueryString(1);

        $this->assertSame("page%5Bnumber%5D=1", $queryString);
    }

    private function createPagination(int $page): FixedPageBasedPagination
    {
        return new FixedPageBasedPagination($page);
    }
}
