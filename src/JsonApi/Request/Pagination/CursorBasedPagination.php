<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use WoohooLabs\Yin\Utils;

use function http_build_query;

class CursorBasedPagination
{
    /**
     * @param array<array-key, mixed> $paginationQueryParams
     */
    public static function fromPaginationQueryParams(array $paginationQueryParams, mixed $defaultCursor = null, int $defaultSize = 0): CursorBasedPagination
    {
        return new CursorBasedPagination(
            $paginationQueryParams["cursor"] ?? $defaultCursor,
            Utils::getIntegerFromQueryParam($paginationQueryParams, "size", $defaultSize)
        );
    }

    public function __construct(
        protected mixed $cursor,
        protected int $size = 0
    ) {
    }

    public function getCursor(): mixed
    {
        return $this->cursor;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public static function getPaginationQueryString(mixed $cursor, int $size): string
    {
        return http_build_query(static::getPaginationQueryParams($cursor, $size));
    }

    /**
     * @return array{page: array{cursor: mixed, size: int}}
     */
    public static function getPaginationQueryParams(mixed $cursor, int $size): array
    {
        return [
            "page" => [
                "cursor" => $cursor,
                "size" => $size,
            ],
        ];
    }
}
