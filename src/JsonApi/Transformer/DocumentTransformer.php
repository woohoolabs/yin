<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Transformer;

use WoohooLabs\Yin\JsonApi\Schema\Data\SingleResourceData;
use WoohooLabs\Yin\JsonApi\Schema\Document\DocumentInterface;

use function array_is_list;

/**
 * @internal
 */
final class DocumentTransformer
{
    /**
     * @var ResourceTransformer
     */
    private $resourceTransformer;

    public function __construct()
    {
        $this->resourceTransformer = new ResourceTransformer();
    }

    public function transformResourceDocument(ResourceDocumentTransformation $transformation): ResourceDocumentTransformation
    {
        $transformation = clone $transformation;

        $transformation->document->initializeTransformation($transformation);
        $transformation->result = $this->transformDocumentMembers($transformation->document, $transformation->additionalMeta) + $transformation->result;
        $this->transformResourceDataMembers($transformation);
        $transformation->document->clearTransformation();

        return $transformation;
    }

    public function transformMetaDocument(ResourceDocumentTransformation $transformation): ResourceDocumentTransformation
    {
        $transformation = clone $transformation;

        $transformation->document->initializeTransformation($transformation);
        $transformation->result = $this->transformMetaDocumentMembers($transformation->document, $transformation->additionalMeta) + $transformation->result;
        $transformation->document->clearTransformation();

        return $transformation;
    }

    public function transformRelationshipDocument(ResourceDocumentTransformation $transformation): ResourceDocumentTransformation
    {
        $transformation = clone $transformation;

        $transformation->document->initializeTransformation($transformation);
        $this->transformRelationshipDataMembers($transformation);
        $transformation->document->clearTransformation();

        return $transformation;
    }

    public function transformErrorDocument(ErrorDocumentTransformation $transformation): ErrorDocumentTransformation
    {
        $transformation = clone $transformation;

        $transformation->result = $this->transformDocumentMembers($transformation->document, $transformation->additionalMeta) + $transformation->result;
        $this->transformErrors($transformation);

        return $transformation;
    }

    /**
     * @param array<mixed> $additionalMeta
     * @return array<string, mixed>
     */
    public function transformMetaDocumentMembers(DocumentInterface $document, array $additionalMeta): array
    {
        $members = $this->transformDocumentMembers($document, $additionalMeta);
        $meta = $members["meta"] ?? [];
        if (array_is_list($meta)) {
            $members["meta"] = (object) $meta;
        }

        return $members;
    }

    /**
     * @param array<mixed> $additionalMeta
     * @return array{jsonapi?: array<mixed>, meta?: array<mixed>, links?: array<mixed>}
     */
    private function transformDocumentMembers(DocumentInterface $document, array $additionalMeta): array
    {
        $members = [];
        $jsonApi = $document->getJsonApi();
        if ($jsonApi !== null) {
            $members["jsonapi"] = $jsonApi->transform();
        }

        $meta = $document->getMeta();
        foreach ($additionalMeta as $metaKey => $metaValue) {
            $meta[$metaKey] = $metaValue;
        }

        if (!empty($meta)) {
            $members["meta"] = $meta;
        }

        $links = $document->getLinks();
        if ($links !== null) {
            $members["links"] = $links->transform();
        }

        return $members;
    }

    private function transformResourceDataMembers(ResourceDocumentTransformation $transformation): void
    {
        $data = $transformation->document->getData($transformation, $this->resourceTransformer);

        $transformation->result["data"] = $data->transformPrimaryData();

        if ($data->hasIncludedResources() || $transformation->request->hasIncludedRelationships() || $transformation->request->getQueryParam("include") === "") {
            $transformation->result["included"] = $data->transformIncluded();
        }
    }

    private function transformRelationshipDataMembers(ResourceDocumentTransformation $transformation): void
    {
        $data = new SingleResourceData();

        $result = $transformation->document->getRelationshipData($transformation, $this->resourceTransformer, $data);
        if ($result !== null) {
            $transformation->result = $result;
        }

        if ($data->hasIncludedResources() || $transformation->request->hasIncludedRelationships() || $transformation->request->getQueryParam("include") === "") {
            $transformation->result["included"] = $data->transformIncluded();
        }
    }

    /**
     * Returns the content as an array with all the provided members of the error document. You can also pass
     * additional meta information for the document in the $additionalMeta argument.
     */
    private function transformErrors(ErrorDocumentTransformation $transformation): void
    {
        $transformation->result["errors"] = [];
        foreach ($transformation->document->getErrors() as $error) {
            $transformation->result["errors"][] = $error->transform();
        }
    }
}
