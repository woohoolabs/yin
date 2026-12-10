<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\FixedPageBasedPaginationLinkProviderTrait;

class StubFixedPageBasedPaginationProvider
{
    use FixedPageBasedPaginationLinkProviderTrait;

    public function __construct(
        private int $totalItems,
        private int $page,
        private int $size
    ) {
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getSize(): int
    {
        return $this->size;
    }
}
