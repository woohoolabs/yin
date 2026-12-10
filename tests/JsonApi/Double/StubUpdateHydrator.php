<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use LogicException;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Hydrator\UpdateHydratorTrait;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

class StubUpdateHydrator
{
    use UpdateHydratorTrait;

    public function __construct(
        private bool $validationException = false
    ) {
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected function validateType(array $data, ExceptionFactoryInterface $exceptionFactory): void
    {
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function setId(mixed $domainObject, string $id): array
    {
        $domainObject["id"] = $id;

        return $domainObject;
    }

    protected function validateRequest(JsonApiRequestInterface $request): void
    {
        if ($this->validationException) {
            throw new LogicException();
        }
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected function hydrateAttributes(mixed $domainObject, array $data): mixed
    {
        return $domainObject;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected function hydrateRelationships(mixed $domainObject, array $data, ExceptionFactoryInterface $exceptionFactory): mixed
    {
        return $domainObject;
    }

    protected function getRelationshipHydrator(mixed $domainObject): array
    {
        return [];
    }

    /**
     * @param array<array-key, mixed>|null $data
     * @param array<array-key, mixed>|null $relationshipData
     */
    protected function doHydrateRelationship(
        mixed $domainObject,
        string $relationshipName,
        callable $hydrator,
        ExceptionFactoryInterface $exceptionFactory,
        ?array $relationshipData,
        ?array $data
    ): mixed {
        return $domainObject;
    }
}
