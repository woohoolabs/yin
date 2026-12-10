<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Pagination;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubOffsetBasedPaginationProvider;

class OffsetBasedPaginationProviderTraitTest extends TestCase
{
    public function testGetSelfLinkWhenOffsetIsNegative(): void
    {
        $provider = $this->createProvider(10, -6, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenOffsetIsZero(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetSelfLinkWhenLimitIsNegative(): void
    {
        $provider = $this->createProvider(10, 0, -1);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenLimitIsZero(): void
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
        $provider = $this->createProvider(0, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenOffsetIsTooMuch(): void
    {
        $provider = $this->createProvider(30, 30, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetSelfLinkWhenOnlyPathIsProvided(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathWithQueryStringSeparatorIsProvided(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathWithQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?a=b", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?a=b&page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathAndAdditionalQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users?a=b", "a=c&b=d");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?a=c&b=d&page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetSelfLinkWhenPathAndAdditionalPaginationQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(10, 0, 10);

        $link = $provider->getSelfLink("https://example.com/api/users", "page[offset]=0&page[limit]=0");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetFirstLinkWhenTotalItemsIsZero(): void
    {
        $provider = $this->createProvider(0, 2, 10);

        $link = $provider->getFirstLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetFirstLinkWhenLimitIsZero(): void
    {
        $provider = $this->createProvider(10, 0, 0);

        $link = $provider->getFirstLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetFirstLink(): void
    {
        $provider = $this->createProvider(10, 2, 10);

        $link = $provider->getFirstLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetLastLink(): void
    {
        $provider = $this->createProvider(50, 2, 10);

        $link = $provider->getLastLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=40&page%5Blimit%5D=10", $href);
    }

    public function testGetLastLinkWhenQueryStringIsProvided(): void
    {
        $provider = $this->createProvider(50, 2, 10);

        $link = $provider->getLastLink("https://example.com/api/users?a=b", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?a=b&page%5Boffset%5D=40&page%5Blimit%5D=10", $href);
    }

    public function testGetPrevLinkWhenOffsetIsZero(): void
    {
        $provider = $this->createProvider(50, 0, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetPrevLinkWhenPageIsTruncated(): void
    {
        $provider = $this->createProvider(50, 9, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetPrevLink(): void
    {
        $provider = $this->createProvider(50, 10, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=0&page%5Blimit%5D=10", $href);
    }

    public function testGetPrevLinkWhenOffsetIsMoreThanLimit(): void
    {
        $provider = $this->createProvider(50, 16, 10);

        $link = $provider->getPrevLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=6&page%5Blimit%5D=10", $href);
    }

    public function testGetNextLinkWhenOffsetIsLast(): void
    {
        $provider = $this->createProvider(50, 41, 10);

        $link = $provider->getNextLink("https://example.com/api/users", "");

        $this->assertNull($link);
    }

    public function testGetNextLink(): void
    {
        $provider = $this->createProvider(50, 10, 10);

        $link = $provider->getNextLink("https://example.com/api/users", "");
        $href = $link !== null ? $link->getHref() : "";

        $this->assertSame("https://example.com/api/users?page%5Boffset%5D=20&page%5Blimit%5D=10", $href);
    }

    private function createProvider(int $totalItems, int $offset, int $limit): StubOffsetBasedPaginationProvider
    {
        return new StubOffsetBasedPaginationProvider($totalItems, $offset, $limit);
    }
}
