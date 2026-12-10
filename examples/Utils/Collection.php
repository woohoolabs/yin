<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Examples\Utils;

use ArrayIterator;
use IteratorAggregate;
use WoohooLabs\Yin\JsonApi\Schema\Pagination\PageBasedPaginationLinkProviderTrait;
use WoohooLabs\Yin\JsonApi\Schema\Pagination\PaginationLinkProviderInterface;

class Collection implements IteratorAggregate, PaginationLinkProviderInterface
{
    use PageBasedPaginationLinkProviderTrait;

    private ArrayIterator $items;

    public function __construct(
        array $items,
        private int $totalItems = 0,
        private int $page = 0,
        private int $size = 0
    ) {
        $this->items = new ArrayIterator($items);
    }

    public function getIterator(): ArrayIterator
    {
        return $this->items;
    }

    public function addItem(mixed $item): void
    {
        $this->items->append($item);
    }

    public function setItems(ArrayIterator $items): void
    {
        $this->items = $items;
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function setTotalItems(int $totalItems): void
    {
        $this->totalItems = $totalItems;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function setPage(int $page): void
    {
        $this->page = $page;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function setSize(int $size): void
    {
        $this->size = $size;
    }
}
