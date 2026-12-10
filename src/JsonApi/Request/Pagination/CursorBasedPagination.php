<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use WoohooLabs\Yin\Utils;

use function http_build_query;

/** @template TCursor = mixed */
class CursorBasedPagination
{
    /**
     * @param array<array-key, TValue> $paginationQueryParams
     * @param TDefault $defaultCursor
     * @return CursorBasedPagination<covariant TValue|TDefault>
     *
     * @template TValue = never
     * @template TDefault = null
     */
    public static function fromPaginationQueryParams(array $paginationQueryParams, mixed $defaultCursor = null, int $defaultSize = 0): CursorBasedPagination
    {
        return new CursorBasedPagination(
            $paginationQueryParams["cursor"] ?? $defaultCursor,
            Utils::getIntegerFromQueryParam($paginationQueryParams, "size", $defaultSize)
        );
    }

    /** @param TCursor $cursor */
    public function __construct(
        protected mixed $cursor,
        protected int $size = 0
    ) {
    }

    /** @return TCursor */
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
     * @param TValue $cursor
     * @return array{page: array{cursor: TValue, size: int}}
     *
     * @template TValue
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
