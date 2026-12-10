<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Double;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Data\DataInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\AbstractResourceDocument;
use WoohooLabs\Yin\JsonApi\Schema\JsonApiObject;
use WoohooLabs\Yin\JsonApi\Schema\Link\DocumentLinks;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceDocumentTransformation;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformer;

class StubResourceDocument extends AbstractResourceDocument
{
    protected ?JsonApiObject $jsonApi = null;

    protected ?DocumentLinks $links = null;

    protected ?DataInterface $data = null;

    /**
     * @param array<mixed> $meta
     * @param array<string, mixed> $relationshipResponseContent
     */
    public function __construct(
        ?JsonApiObject $jsonApi = null,
        protected array $meta = [],
        ?DocumentLinks $links = null,
        ?DataInterface $data = null,
        protected array $relationshipResponseContent = []
    ) {
        $this->jsonApi = $jsonApi;
        $this->links = $links;
        $this->data = $data;
    }

    public function getJsonApi(): ?JsonApiObject
    {
        return $this->jsonApi;
    }

    public function getMeta(): array
    {
        return $this->meta;
    }

    public function getLinks(): ?DocumentLinks
    {
        return $this->links;
    }

    public function getData(ResourceDocumentTransformation $transformation, ResourceTransformer $transformer): DataInterface
    {
        return $this->data ?? new DummyData();
    }

    public function getRelationshipData(
        ResourceDocumentTransformation $transformation,
        ResourceTransformer $transformer,
        DataInterface $data
    ): ?array {
        $ownData = $this->getData($transformation, $transformer);

        $included = $ownData->transformIncluded();
        $data->setIncludedResources($included);

        return $this->relationshipResponseContent;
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

    /**
     * @return array<mixed>
     */
    public function getAdditionalMeta(): array
    {
        return $this->additionalMeta;
    }
}
