<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request\Pagination;

use function http_build_query;

/** @template TCursor = mixed */
class FixedCursorBasedPagination
{
    /**
     * @param array<array-key, TValue> $paginationQueryParams
     * @param TDefault $defaultCursor
     * @return FixedCursorBasedPagination<covariant TValue|TDefault>
     *
     * @template TValue = never
     * @template TDefault = null
     */
    public static function fromPaginationQueryParams(array $paginationQueryParams, mixed $defaultCursor = null): FixedCursorBasedPagination
    {
        return new FixedCursorBasedPagination(
            $paginationQueryParams["cursor"] ?? $defaultCursor
        );
    }

    /** @param TCursor $cursor */
    public function __construct(
        protected mixed $cursor
    ) {
    }

    /** @return TCursor */
    public function getCursor(): mixed
    {
        return $this->cursor;
    }

    public static function getPaginationQueryString(mixed $cursor): string
    {
        return http_build_query(static::getPaginationQueryParams($cursor));
    }

    /**
     * @param TValue $cursor
     * @return array{page: array{cursor: TValue}}
     *
     * @template TValue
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
