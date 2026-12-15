<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

/** Optional for custom factories implementing the original exception factory contract. */
interface ResourceIdentityExceptionFactoryInterface extends ExceptionFactoryInterface
{
    public function createResourceIdMismatchException(string $currentId, string $expectedId): JsonApiExceptionInterface;
}
