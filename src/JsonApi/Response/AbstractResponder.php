<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Response;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\DocumentInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\ErrorDocumentInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\ResourceDocumentInterface;
use WoohooLabs\Yin\JsonApi\Serializer\SerializerInterface;
use WoohooLabs\Yin\JsonApi\Transformer\DocumentTransformer;
use WoohooLabs\Yin\JsonApi\Transformer\ErrorDocumentTransformation;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceDocumentTransformation;

use function array_key_exists;
use function array_map;
use function explode;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function strtolower;

abstract class AbstractResponder
{
    /**
     * @var JsonApiRequestInterface
     */
    protected $request;

    /**
     * @var DocumentTransformer
     */
    protected $documentTransformer;

    /**
     * @var ExceptionFactoryInterface $exceptionFactory
     */
    protected $exceptionFactory;

    /**
     * @var SerializerInterface
     */
    protected $serializer;

    public function __construct(
        JsonApiRequestInterface $request,
        protected readonly ResponseFactoryInterface $responseFactory,
        ExceptionFactoryInterface $exceptionFactory,
        SerializerInterface $serializer
    ) {
        $this->request = $request;
        $this->documentTransformer = new DocumentTransformer();
        $this->exceptionFactory = $exceptionFactory;
        $this->serializer = $serializer;
    }

    /**
     * @param mixed $object
     * @param array<mixed> $additionalMeta
     */
    protected function getResourceResponse(
        ResourceDocumentInterface $document,
        $object,
        int $statusCode,
        array $additionalMeta = []
    ): ResponseInterface {
        $transformation = new ResourceDocumentTransformation(
            $document,
            $object,
            $this->request,
            "",
            "",
            $additionalMeta,
            $this->exceptionFactory
        );

        $transformation = $this->documentTransformer->transformResourceDocument($transformation);
        $response = $this->getResponse($document, $statusCode);
        if ($statusCode === 201) {
            $response = $this->withCreatedResourceLocation($transformation, $response);
        }

        return $this->serializer->serialize($response, $transformation->result);
    }

    /**
     * @param mixed $object
     * @param array<mixed> $additionalMeta
     */
    protected function getMetaResponse(
        DocumentInterface $document,
        $object,
        int $statusCode,
        array $additionalMeta = []
    ): ResponseInterface {
        if ($document instanceof ResourceDocumentInterface) {
            $transformation = new ResourceDocumentTransformation(
                $document,
                $object,
                $this->request,
                "",
                "",
                $additionalMeta,
                $this->exceptionFactory
            );

            $members = $this->documentTransformer->transformMetaDocument($transformation)->result;
        } else {
            $members = $this->documentTransformer->transformMetaDocumentMembers($document, $additionalMeta);
        }

        $response = $this->getResponse($document, $statusCode);

        return $this->serializer->serialize($response, $members);
    }

    /**
     * @param mixed $object
     * @param array<mixed> $additionalMeta
     */
    protected function getRelationshipResponse(
        string $relationshipName,
        ResourceDocumentInterface $document,
        $object,
        int $statusCode,
        array $additionalMeta = []
    ): ResponseInterface {
        $transformation = new ResourceDocumentTransformation(
            $document,
            $object,
            $this->request,
            "",
            $relationshipName,
            $additionalMeta,
            $this->exceptionFactory
        );

        $transformation = $this->documentTransformer->transformRelationshipDocument($transformation);
        $response = $this->getResponse($document, $statusCode);

        return $this->serializer->serialize($response, $transformation->result);
    }

    /**
     * @param array<mixed> $additionalMeta
     */
    protected function getErrorResponse(
        ErrorDocumentInterface $document,
        ?int $statusCode = null,
        array $additionalMeta = []
    ): ResponseInterface {
        $transformation = new ErrorDocumentTransformation(
            $document,
            $this->request,
            $additionalMeta,
            $this->exceptionFactory
        );

        $transformation = $this->documentTransformer->transformErrorDocument($transformation);
        $response = $this->getResponse($document, $document->getStatusCode($statusCode));

        return $this->serializer->serialize($response, $transformation->result);
    }

    protected function getResponse(DocumentInterface $document, int $statusCode): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($statusCode);
        $response = $this->getResponseWithContentTypeHeader($document, $response);
        $vary = array_map("trim", explode(",", strtolower($response->getHeaderLine("Vary"))));
        if (in_array("accept", $vary, true) === false && in_array("*", $vary, true) === false) {
            $response = $response->withAddedHeader("Vary", "Accept");
        }

        return $response;
    }

    protected function getResponseWithContentTypeHeader(DocumentInterface $document, ResponseInterface $response): ResponseInterface
    {
        $links = $document->getLinks();
        if ($links === null) {
            return $response->withHeader("content-type", "application/vnd.api+json");
        }

        $profiles = $links->getProfiles();
        if (empty($profiles)) {
            return $response->withHeader("content-type", "application/vnd.api+json");
        }

        $hrefs = [];
        foreach ($profiles as $profile) {
            $hrefs[] = $profile->getHref();
        }
        $profileLinks = implode(" ", $hrefs);

        return $response->withHeader("content-type", "application/vnd.api+json;profile=\"$profileLinks\"");
    }

    private function withCreatedResourceLocation(ResourceDocumentTransformation $transformation, ResponseInterface $response): ResponseInterface
    {
        $data = $transformation->result["data"];
        $links = is_array($data) ? $data["links"] ?? null : null;
        if (!is_array($links) || !array_key_exists("self", $links)) {
            return $this->getResponseWithLocationHeader($transformation->document, $response);
        }

        $self = $links["self"];
        $href = is_array($self) ? $self["href"] ?? null : $self;

        return is_string($href) ? $response->withHeader("location", $href) : $response->withoutHeader("location");
    }

    protected function getResponseWithLocationHeader(DocumentInterface $document, ResponseInterface $response): ResponseInterface
    {
        $links = $document->getLinks();
        if ($links === null) {
            return $response;
        }

        $self = $links->getSelf();
        if ($self !== null) {
            $response = $response->withHeader("location", $links->getBaseUri() . $self->getHref());
        }

        return $response;
    }
}
