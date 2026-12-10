<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use LogicException;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Hydrator\CreateHydratorTrait;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

class StubCreateHydrator
{
    use CreateHydratorTrait;

    private bool $isClientGeneratedIdException;

    private string $generatedId;

    private bool $logicException;

    public function __construct(bool $isClientGeneratedIdException, string $generatedId, bool $logicException)
    {
        $this->isClientGeneratedIdException = $isClientGeneratedIdException;
        $this->generatedId = $generatedId;
        $this->logicException = $logicException;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected function validateType(array $data, ExceptionFactoryInterface $exceptionFactory): void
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
}
