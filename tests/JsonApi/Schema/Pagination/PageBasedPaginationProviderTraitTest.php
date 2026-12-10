<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubPageBasedPaginationProvider;

class PageBasedPaginationProviderTraitTest extends TestCase
{
    public function testGetSelfLinkWhenPageIsNegative(): void
    {
        $provider = $this->createProvider(10, -6, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenPageIsZero(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenSizeIsNegative(): void
    {
        $provider = $this->createProvider(10, 1, -1);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenSizeIsZero(): void
    {
        $provider = $this->createProvider(10, 1, 0);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenTotalItemsIsNegative(): void
    {
        $provider = $this->createProvider(-30, 1, 0);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenTotalItemsIsZero(): void
    {
        $provider = $this->createProvider(0, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenPageIsMoreThanLastPage(): void
    {
        $provider = $this->createProvider(30, 31, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenPathIsProvided(): void
    {
        $provider = $this->createProvider(10, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathWithQueryStringSeparatorIsProvided(): void
    {
        $provider = $this->createProvider(10, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathAndAdditionalQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?a=b", "a=c&b=d");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?a=c&b=d&page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathAndAdditionalPaginationQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "page[number]=0&page[size]=0");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathWithQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 1, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?a=b", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?a=b&page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetFirstLinkWhenTotalItemsIsZero(): void
    {
        $provider = $this->createProvider(0, 2, 10);

        $link = $provider->getFirstLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetFirstLinkWhenSizeIsZero(): void
    {
        $provider = $this->createProvider(10, 2, 0);

        $link = $provider->getFirstLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetFirstLink(): void
    {
        $provider = $this->createProvider(10, 2, 10);

        $link = $provider->getFirstLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetLastLinkWhenTotalItemsIsZero(): void
    {
        $provider = $this->createProvider(0, 2, 10);

        $link = $provider->getLastLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetLastLinkWhenSizeIsZero(): void
    {
        $provider = $this->createProvider(50, 2, 0);

        $link = $provider->getLastLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetLastLink(): void
    {
        $provider = $this->createProvider(50, 2, 10);

        $link = $provider->getLastLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=5&page%5Bsize%5D=10", $href);
    }

    public function testGetPrevLinkWhenPageIsFirst(): void
    {
        $provider = $this->createProvider(50, 1, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetPrevLinkWhenPageIsLast(): void
    {
        $provider = $this->createProvider(50, 5, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=4&page%5Bsize%5D=10", $href);
    }

    public function testGetPrevLink(): void
    {
        $provider = $this->createProvider(50, 2, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=1&page%5Bsize%5D=10", $href);
    }

    public function testGetNextLinkWhenPageIsLast(): void
    {
        $provider = $this->createProvider(50, 5, 10);

        $link = $provider->getNextLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetNextLinkWhenPageIsBeforeLast(): void
    {
        $provider = $this->createProvider(50, 4, 10);

        $link = $provider->getNextLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=5&page%5Bsize%5D=10", $href);
    }

    public function testGetNextLink(): void
    {
        $provider = $this->createProvider(50, 2, 10);

        $link = $provider->getNextLink("https://example.com/api/users?", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Bnumber%5D=3&page%5Bsize%5D=10", $href);
    }

    private function createProvider(int $totalItems, int $page, int $size): StubPageBasedPaginationProvider
    {
        return new StubPageBasedPaginationProvider($totalItems, $page, $size);
    }
}
