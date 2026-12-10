<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\CursorBasedPaginationLinkProviderTrait;

class StubCursorBasedPaginationProvider
{
    use CursorBasedPaginationLinkProviderTrait;

    private mixed $firstItem = null;

    private mixed $lastItem = null;

    private mixed $currentItem = null;

    private mixed $previousItem = null;

    private mixed $nextItem = null;

    private int $size;

    public function __construct(mixed $firstItem, mixed $lastItem, mixed $currentItem, mixed $previousItem, mixed $nextItem, int $size)
    {
        $this->firstItem = $firstItem;
        $this->lastItem = $lastItem;
        $this->currentItem = $currentItem;
        $this->previousItem = $previousItem;
        $this->nextItem = $nextItem;
        $this->size = $size;
    }

    public function getFirstItem(): mixed
    {
        return $this->firstItem;
    }

    public function getLastItem(): mixed
    {
        return $this->lastItem;
    }

    public function getCurrentItem(): mixed
    {
        return $this->currentItem;
    }

    public function getPreviousItem(): mixed
    {
        return $this->previousItem;
    }

    public function getNextItem(): mixed
    {
        return $this->nextItem;
    }

    public function getSize(): int
    {
        return $this->size;
    }
}
