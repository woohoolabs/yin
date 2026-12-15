<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Negotiation;

use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamUnrecognized;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJson;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentityExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

class RequestValidator extends AbstractMessageValidator
{
    /**
     * @throws MediaTypeUnsupported|MediaTypeUnacceptable|JsonApiExceptionInterface
     */
    public function negotiate(JsonApiRequestInterface $request): void
    {
        try {
            $request->validateContentTypeHeader();
            $request->validateAcceptHeader();
        } catch (MediaTypeUnacceptable $e) {
            throw $this->exceptionFactory->createMediaTypeUnacceptableException($request, $e->getMediaTypeName());
        } catch (MediaTypeUnsupported $e) {
            throw $this->exceptionFactory->createMediaTypeUnsupportedException($request, $e->getMediaTypeName());
        }
    }

    /**
     * @throws QueryParamUnrecognized|JsonApiExceptionInterface
     */
    public function validateQueryParams(JsonApiRequestInterface $request): void
    {
        try {
            $request->validateQueryParams();
        } catch (QueryParamUnrecognized $e) {
            throw $this->exceptionFactory->createQueryParamUnrecognizedException(
                $request,
                $e->getUnrecognizedQueryParam()
            );
        }
    }

    /**
     * @throws RequestBodyInvalidJson|JsonApiExceptionInterface
     */
    public function validateJsonBody(JsonApiRequestInterface $request): void
    {
        $body = $request->getBody();
        $errorMessage = $this->validateJsonMessage($body->__toString());

        if ($body->isSeekable()) {
            $body->rewind();
        }

        if ($errorMessage !== "") {
            throw $this->exceptionFactory->createRequestBodyInvalidJsonException(
                $request,
                $errorMessage,
                $this->includeOriginalMessage
            );
        }
    }

    /**
     * @throws JsonApiExceptionInterface
     */
    public function validateTopLevelMembers(JsonApiRequestInterface $request): void
    {
        $request->validateTopLevelMembers();
    }

    /**
     * Checks the type of a single primary resource, for example when creating it.
     *
     * @param string|list<string> $acceptedTypes
     * @throws JsonApiExceptionInterface
     */
    public function validateResourceType(JsonApiRequestInterface $request, string|array $acceptedTypes): void
    {
        $this->requireResourceOfType($request, $acceptedTypes);
    }

    /**
     * Checks that the primary resource matches the type and ID of the target endpoint.
     *
     * @param string|list<string> $acceptedTypes
     * @throws JsonApiExceptionInterface
     */
    public function validateResourceIdentity(JsonApiRequestInterface $request, string|array $acceptedTypes, string $expectedId): void
    {
        $data = $this->requireResourceOfType($request, $acceptedTypes);
        $id = ResourceValidation::requireId($data, $this->exceptionFactory);
        if ($id === $expectedId) {
            return;
        }

        $factory = $this->exceptionFactory instanceof ResourceIdentityExceptionFactoryInterface
            ? $this->exceptionFactory
            : new DefaultExceptionFactory();

        throw $factory->createResourceIdMismatchException($id, $expectedId);
    }

    /**
     * @param string|list<string> $acceptedTypes
     * @return array<array-key, mixed>
     * @throws JsonApiExceptionInterface
     */
    private function requireResourceOfType(JsonApiRequestInterface $request, string|array $acceptedTypes): array
    {
        $data = ResourceValidation::requireResource($request, $this->exceptionFactory);
        ResourceValidation::validateType($data, (array) $acceptedTypes, $this->exceptionFactory);

        return $data;
    }
}
