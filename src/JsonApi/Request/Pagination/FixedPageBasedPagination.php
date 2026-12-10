<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use WoohooLabs\Yin\Utils;

use function http_build_query;

class FixedPageBasedPagination
{
    /**
     * @param array<array-key, mixed> $paginationQueryParams
     */
    public static function fromPaginationQueryParams(array $paginationQueryParams, int $defaultPage = 0): FixedPageBasedPagination
    {
        return new FixedPageBasedPagination(
            Utils::getIntegerFromQueryParam($paginationQueryParams, "number", $defaultPage)
        );
    }

    public function __construct(
        protected int $page
    ) {
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public static function getPaginationQueryString(int $page): string
    {
        return http_build_query(static::getPaginationQueryParams($page));
    }

    /**
     * @return array{page: array{number: int}}
     */
    public static function getPaginationQueryParams(int $page): array
    {
        return [
            "page" => [
                "number" => $page,
            ],
        ];
    }
}
