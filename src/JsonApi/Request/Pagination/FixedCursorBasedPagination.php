<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use function http_build_query;

class FixedCursorBasedPagination
{
    /**
     * @param array<array-key, mixed> $paginationQueryParams
     */
    public static function fromPaginationQueryParams(array $paginationQueryParams, mixed $defaultCursor = null): FixedCursorBasedPagination
    {
        return new FixedCursorBasedPagination(
            $paginationQueryParams["cursor"] ?? $defaultCursor
        );
    }

    public function __construct(
        protected mixed $cursor
    ) {
    }

    public function getCursor(): mixed
    {
        return $this->cursor;
    }

    public static function getPaginationQueryString(mixed $cursor): string
    {
        return http_build_query(static::getPaginationQueryParams($cursor));
    }

    /**
     * @return array{page: array{cursor: mixed}}
     */
    public static function getPaginationQueryParams(mixed $cursor): array
    {
        return [
            "page" => [
                "cursor" => $cursor,
            ],
        ];
    }
}
