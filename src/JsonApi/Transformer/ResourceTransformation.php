<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Transformer;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Resource\ResourceInterface;

/**
 * @internal
 */
class ResourceTransformation
{
    public ?ResourceInterface $resource = null;

    public mixed $object = null;

    public string $resourceType;

    public JsonApiRequestInterface $request;

    public string $basePath;

    public string $requestedRelationshipName;

    public string $currentRelationshipName;

    public ExceptionFactoryInterface $exceptionFactory;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $result = null;

    public function __construct(
        ?ResourceInterface $resource,
        mixed $object,
        string $resourceType,
        JsonApiRequestInterface $request,
        string $basePath,
        string $requestedRelationshipName,
        string $currentRelationshipName,
        ExceptionFactoryInterface $exceptionFactory
    ) {
        $this->resource = $resource;
        $this->object = $object;
        $this->resourceType = $resourceType;
        $this->request = $request;
        $this->basePath = $basePath;
        $this->requestedRelationshipName = $requestedRelationshipName;
        $this->currentRelationshipName = $currentRelationshipName;
        $this->exceptionFactory = $exceptionFactory;
    }
}
