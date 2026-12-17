<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Negotiation;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

use function array_is_list;
use function array_key_exists;
use function in_array;
use function is_array;
use function is_string;

/** @internal Shared by the request validator and the create and update hydrators. */
final class ResourceValidation
{
    /**
     * @return array<array-key, mixed>
     * @throws JsonApiExceptionInterface
     */
    public static function requireResource(JsonApiRequestInterface $request, ExceptionFactoryInterface $exceptionFactory): array
    {
        $data = $request->getResource();
        if ($data === null) {
            throw $exceptionFactory->createDataMemberMissingException($request);
        }

        // The default deserializer represents an empty JSON object as an empty array.
        if (is_array($data) === false || ($data !== [] && array_is_list($data))) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => "/data", "message" => "The data member must be a single resource object"]],
                false
            );
        }

        if (array_key_exists("type", $data) && is_string($data["type"]) === false) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => "/data/type", "message" => "The resource type must be a string"]],
                false
            );
        }

        if (array_key_exists("attributes", $data)) {
            self::validateAttributes($data["attributes"], $request, $exceptionFactory);
        }

        return $data;
    }

    /**
     * @phpstan-assert array<string, mixed> $attributes
     * @throws JsonApiExceptionInterface
     */
    public static function validateAttributes(
        mixed $attributes,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        // The default deserializer also represents an empty object as [].
        if (is_array($attributes) === false || ($attributes !== [] && array_is_list($attributes))) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => "/data/attributes", "message" => "The attributes member must be an object"]],
                false
            );
        }
    }

    /**
     * @param array<array-key, mixed> $data
     * @param list<string> $acceptedTypes
     * @throws JsonApiExceptionInterface
     */
    public static function validateType(array $data, array $acceptedTypes, ExceptionFactoryInterface $exceptionFactory): void
    {
        if (isset($data["type"]) === false || $data["type"] === "") {
            throw $exceptionFactory->createResourceTypeMissingException();
        }

        if (in_array($data["type"], $acceptedTypes, true) === false) {
            throw $exceptionFactory->createResourceTypeUnacceptableException($data["type"], $acceptedTypes);
        }
    }

    /**
     * @param array<array-key, mixed> $data
     * @throws JsonApiExceptionInterface
     */
    public static function requireId(array $data, ExceptionFactoryInterface $exceptionFactory): string
    {
        if (array_key_exists("id", $data) === false || $data["id"] === "") {
            throw $exceptionFactory->createResourceIdMissingException();
        }

        if (is_string($data["id"]) === false) {
            throw $exceptionFactory->createResourceIdInvalidException($data["id"]);
        }

        return $data["id"];
    }
}
