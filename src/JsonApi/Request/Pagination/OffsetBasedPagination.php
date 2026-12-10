<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use WoohooLabs\Yin\Utils;

use function http_build_query;

class OffsetBasedPagination
{
    /**
     * @param array<array-key, mixed> $paginationQueryParams
     */
    public static function fromPaginationQueryParams(
        array $paginationQueryParams,
        int $defaultOffset = 0,
        int $defaultLimit = 0
    ): OffsetBasedPagination {
        return new OffsetBasedPagination(
            Utils::getIntegerFromQueryParam($paginationQueryParams, "offset", $defaultOffset),
            Utils::getIntegerFromQueryParam($paginationQueryParams, "limit", $defaultLimit)
        );
    }

    public function __construct(
        protected int $offset,
        protected int $limit
    ) {
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public static function getPaginationQueryString(int $offset, int $limit): string
    {
        return http_build_query(static::getPaginationQueryParams($offset, $limit));
    }

    /**
     * @return array{page: array{offset: int, limit: int}}
     */
    public static function getPaginationQueryParams(int $offset, int $limit): array
    {
        return [
            "page" => [
                "offset" => $offset,
                "limit" => $limit,
            ],
        ];
    }
}
