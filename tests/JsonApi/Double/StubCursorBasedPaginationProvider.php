<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\CursorBasedPaginationLinkProviderTrait;

readonly class StubCursorBasedPaginationProvider
{
    use CursorBasedPaginationLinkProviderTrait;

    public function __construct(
        private ?int $firstItem,
        private ?int $lastItem,
        private ?int $currentItem,
        private ?int $previousItem,
        private ?int $nextItem,
        private int $size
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

    public function getSize(): int
    {
        return $this->size;
    }
}
