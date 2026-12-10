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

    public function __construct(
        ?ResourceInterface $resource,
        mixed $object,
        public string $resourceType,
        public JsonApiRequestInterface $request,
        public string $basePath,
        public string $requestedRelationshipName,
        public string $currentRelationshipName,
        public ExceptionFactoryInterface $exceptionFactory
    ) {
        $this->resource = $resource;
        $this->object = $object;
    }

    /**
     * @var array<string, mixed>|null
     */
    public ?array $result = null;
}
