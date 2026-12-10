<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\OffsetBasedPaginationLinkProviderTrait;

class StubOffsetBasedPaginationProvider
{
    use OffsetBasedPaginationLinkProviderTrait;

    public function __construct(
        private int $totalItems,
        private int $offset,
        private int $limit
    ) {
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    protected function getOffset(): int
    {
        return $this->offset;
    }

    protected function getLimit(): int
    {
        return $this->limit;
    }
}
