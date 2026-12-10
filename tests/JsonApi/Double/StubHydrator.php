<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Hydrator\AbstractHydrator;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

class StubHydrator extends AbstractHydrator
{
    /**
     * @var list<string>
     */
    private array $acceptedTypes;

    /**
     * @var array<string, callable>
     */
    private array $attributeHydrator;

    /**
     * @var array<string, callable>
     */
    private array $relationshipHydrator;

    /**
     * @param list<string> $acceptedTypes
     * @param array<string, callable> $attributeHydrator
     * @param array<string, callable> $relationshipHydrator
     */
    public function __construct(
        array $acceptedTypes = [],
        array $attributeHydrator = [],
        array $relationshipHydrator = []
    ) {
        $this->acceptedTypes = $acceptedTypes;
        $this->attributeHydrator = $attributeHydrator;
        $this->relationshipHydrator = $relationshipHydrator;
    }

    protected function getAcceptedTypes(): array
    {
        return $this->acceptedTypes;
    }

    protected function validateClientGeneratedId(
        string $clientGeneratedId,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
    }

    protected function generateId(): string
    {
        return "1";
    }

    protected function setId(mixed $domainObject, string $id): void
    {
    }

    protected function validateRequest(JsonApiRequestInterface $request): void
    {
    }

    protected function getAttributeHydrator(mixed $domainObject): array
    {
        return $this->attributeHydrator;
    }

    protected function getRelationshipHydrator(mixed $domainObject): array
    {
        return $this->relationshipHydrator;
    }
}
