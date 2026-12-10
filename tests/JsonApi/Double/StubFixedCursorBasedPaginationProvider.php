<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Schema\Pagination\FixedCursorBasedPaginationLinkProviderTrait;

class StubFixedCursorBasedPaginationProvider
{
    use FixedCursorBasedPaginationLinkProviderTrait;

    private mixed $firstItem = null;

    private mixed $lastItem = null;

    private mixed $currentItem = null;

    private mixed $previousItem = null;

    private mixed $nextItem = null;

    public function __construct(mixed $firstItem, mixed $lastItem, mixed $currentItem, mixed $previousItem, mixed $nextItem)
    {
        $this->firstItem = $firstItem;
        $this->lastItem = $lastItem;
        $this->currentItem = $currentItem;
        $this->previousItem = $previousItem;
        $this->nextItem = $nextItem;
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
}
