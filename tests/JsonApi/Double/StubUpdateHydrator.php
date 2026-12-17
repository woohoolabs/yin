<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use LogicException;
use stdClass;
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

    protected function validateType(stdClass $data, ExceptionFactoryInterface $exceptionFactory): void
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

    protected function hydrateAttributes(mixed $domainObject, stdClass $data): mixed
    {
        return $domainObject;
    }

    protected function hydrateRelationships(mixed $domainObject, stdClass $data, ExceptionFactoryInterface $exceptionFactory): mixed
    {
        return $domainObject;
    }

    protected function getRelationshipHydrator(mixed $domainObject): array
    {
        return [];
    }

    /**
     * @param stdClass|list<stdClass>|null $data
     */
    protected function doHydrateRelationship(
        mixed $domainObject,
        string $relationshipName,
        callable $hydrator,
        ExceptionFactoryInterface $exceptionFactory,
        stdClass $relationshipData,
        stdClass|array|null $data
    ): mixed {
        return $domainObject;
    }
}
