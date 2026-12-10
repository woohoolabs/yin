<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;
use WoohooLabs\Yin\JsonApi\Schema\Resource\AbstractResource;

class StubResource extends AbstractResource
{
    protected ?ResourceLinks $links = null;

    /**
     * @param array<string, callable> $attributes
     * @param array<string> $defaultRelationships
     * @param array<mixed> $meta
     * @param array<string, callable> $relationships
     */
    public function __construct(
        protected string $type = "",
        protected string $id = "",
        protected array $meta = [],
        ?ResourceLinks $links = null,
        protected array $attributes = [],
        protected array $defaultRelationships = [],
        protected array $relationships = []
    ) {
        $this->links = $links;
    }

    public function getType(mixed $object): string
    {
        return $this->type;
    }

    public function getId(mixed $object): string
    {
        return $this->id;
    }

    public function getMeta(mixed $object): array
    {
        return $this->meta;
    }

    public function getLinks(mixed $object): ?ResourceLinks
    {
        return $this->links;
    }

    public function getAttributes(mixed $object): array
    {
        return $this->attributes;
    }

    public function getDefaultIncludedRelationships(mixed $object): array
    {
        return $this->defaultRelationships;
    }

    public function getRelationships(mixed $object): array
    {
        return $this->relationships;
    }

    public function getRequest(): ?JsonApiRequestInterface
    {
        return $this->request;
    }

    public function getObject(): mixed
    {
        return $this->object;
    }

    public function getExceptionFactory(): ?ExceptionFactoryInterface
    {
        return $this->exceptionFactory;
    }
}
