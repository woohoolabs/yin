<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use LogicException;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Hydrator\CreateHydratorTrait;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

class StubCreateHydrator
{
    use CreateHydratorTrait;

    public function __construct(
        private bool $isClientGeneratedIdException,
        private string $generatedId,
        private bool $logicException
    ) {
    }

    protected function validateType(stdClass $data, ExceptionFactoryInterface $exceptionFactory): void
    {
    }

    protected function validateClientGeneratedId(
        string $clientGeneratedId,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        if ($this->isClientGeneratedIdException) {
            throw $exceptionFactory->createClientGeneratedIdNotSupportedException($request, $clientGeneratedId);
        }
    }

    protected function generateId(): string
    {
        return $this->generatedId;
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
        if ($this->logicException) {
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
}
