<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\FixedCursorBasedPaginationLinkProviderTrait;

class StubFixedCursorBasedPaginationProvider
{
    use FixedCursorBasedPaginationLinkProviderTrait;

    public function __construct(
        private readonly ?int $firstItem,
        private readonly ?int $lastItem,
        private readonly ?int $currentItem,
        private readonly ?int $previousItem,
        private readonly ?int $nextItem
    ) {
    }

    public function getFirstItem(): ?int
    {
        return $this->firstItem;
    }

    public function getLastItem(): ?int
    {
        return $this->lastItem;
    }

    public function getCurrentItem(): ?int
    {
        return $this->currentItem;
    }

    public function getPreviousItem(): ?int
    {
        return $this->previousItem;
    }

    public function getNextItem(): ?int
    {
        return $this->nextItem;
    }
}
