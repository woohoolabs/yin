<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;
use WoohooLabs\Yin\JsonApi\Schema\Resource\AbstractResource;

class StubResource extends AbstractResource
{
    protected string $type;

    protected string $id;

    /**
     * @var array<mixed>
     */
    protected array $meta;

    protected ?ResourceLinks $links = null;

    /**
     * @var array<string, callable>
     */
    protected array $attributes;

    /**
     * @var array<string>
     */
    protected array $defaultRelationships;

    /**
     * @var array<string, callable>
     */
    protected array $relationships;

    /**
     * @param array<string, callable> $attributes
     * @param array<string> $defaultRelationships
     * @param array<mixed> $meta
     * @param array<string, callable> $relationships
     */
    public function __construct(
        string $type = "",
        string $id = "",
        array $meta = [],
        ?ResourceLinks $links = null,
        array $attributes = [],
        array $defaultRelationships = [],
        array $relationships = []
    ) {
        $this->type = $type;
        $this->id = $id;
        $this->meta = $meta;
        $this->links = $links;
        $this->attributes = $attributes;
        $this->defaultRelationships = $defaultRelationships;
        $this->relationships = $relationships;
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
