<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use WoohooLabs\Yin\Utils;

use function http_build_query;

class PageBasedPagination
{
    /**
     * @param array<array-key, mixed> $paginationQueryParams
     */
    public static function fromPaginationQueryParams(
        array $paginationQueryParams,
        int $defaultPage = 0,
        int $defaultSize = 0
    ): PageBasedPagination {
        return new PageBasedPagination(
            Utils::getIntegerFromQueryParam($paginationQueryParams, "number", $defaultPage),
            Utils::getIntegerFromQueryParam($paginationQueryParams, "size", $defaultSize)
        );
    }

    public function __construct(
        protected int $page,
        protected int $size
    ) {
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public static function getPaginationQueryString(int $page, int $size): string
    {
        return http_build_query(static::getPaginationQueryParams($page, $size));
    }

    /**
     * @return array{page: array{number: int, size: int}}
     */
    public static function getPaginationQueryParams(int $page, int $size): array
    {
        return [
            "page" => [
                "number" => $page,
                "size" => $size,
            ],
        ];
    }
}
