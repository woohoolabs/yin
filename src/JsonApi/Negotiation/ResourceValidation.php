<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Negotiation;

use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

use function array_is_list;
use function get_object_vars;
use function in_array;
use function is_array;
use function is_string;
use function property_exists;
use function str_replace;

/** @internal Shared by the request validator and the create and update hydrators. */
final class ResourceValidation
{
    /**
     * @throws JsonApiExceptionInterface
     */
    public static function requireResource(JsonApiRequestInterface $request, ExceptionFactoryInterface $exceptionFactory): stdClass
    {
        $data = $request->getResource();
        if ($data === null) {
            throw $exceptionFactory->createDataMemberMissingException($request);
        }

        if ($data instanceof stdClass === false) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => "/data", "message" => "The data member must be a single resource object"]],
                false
            );
        }

        if (property_exists($data, "type") && is_string($data->type) === false) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => "/data/type", "message" => "The resource type must be a string"]],
                false
            );
        }

        if (property_exists($data, "attributes")) {
            self::validateObject($data->attributes, "/data/attributes", $request, $exceptionFactory);
        }

        if (property_exists($data, "relationships")) {
            self::validateRelationships($data->relationships, $request, $exceptionFactory);
        }
        if (property_exists($data, "meta")) {
            self::validateObject($data->meta, "/data/meta", $request, $exceptionFactory);
        }

        return $data;
    }

    /** @phpstan-assert stdClass $value */
    public static function validateObject(
        mixed $value,
        string $pointer,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        if ($value instanceof stdClass === false) {
            throw $exceptionFactory->createRequestBodyInvalidJsonApiException(
                $request,
                [["property" => $pointer, "message" => "Expected a JSON object"]],
                false
            );
        }
    }

    /** @phpstan-assert stdClass $relationships */
    public static function validateRelationships(
        mixed $relationships,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        self::validateObject($relationships, "/data/relationships", $request, $exceptionFactory);
        foreach (get_object_vars($relationships) as $name => $relationship) {
            self::validateRelationship($relationship, (string) $name, $request, $exceptionFactory);
        }
    }

    /** @phpstan-assert stdClass $relationship */
    public static function validateRelationship(
        mixed $relationship,
        string $name,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        $path = "/data/relationships/" . str_replace(["~", "/"], ["~0", "~1"], $name);
        self::validateObject($relationship, $path, $request, $exceptionFactory);
        if (property_exists($relationship, "data")) {
            self::validateLinkage($relationship->data, $path . "/data", $request, $exceptionFactory);
        }
        if (property_exists($relationship, "meta")) {
            self::validateObject($relationship->meta, $path . "/meta", $request, $exceptionFactory);
        }
    }

    public static function validateLinkage(
        mixed $data,
        string $path,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        if ($data === null) {
            return;
        }

        if (is_array($data) && array_is_list($data)) {
            foreach ($data as $index => $identifier) {
                self::validateIdentifier($identifier, $path . "/" . $index, $request, $exceptionFactory);
            }
            return;
        }

        self::validateIdentifier($data, $path, $request, $exceptionFactory);
    }

    private static function validateIdentifier(
        mixed $identifier,
        string $path,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        self::validateObject($identifier, $path, $request, $exceptionFactory);
        if (property_exists($identifier, "meta")) {
            self::validateObject($identifier->meta, $path . "/meta", $request, $exceptionFactory);
        }
    }

    /**
     * @param list<string> $acceptedTypes
     * @throws JsonApiExceptionInterface
     */
    public static function validateType(stdClass $data, array $acceptedTypes, ExceptionFactoryInterface $exceptionFactory): void
    {
        if (isset($data->type) === false || $data->type === "") {
            throw $exceptionFactory->createResourceTypeMissingException();
        }

        if (in_array($data->type, $acceptedTypes, true) === false) {
            throw $exceptionFactory->createResourceTypeUnacceptableException($data->type, $acceptedTypes);
        }
    }

    /**
     * @throws JsonApiExceptionInterface
     */
    public static function requireId(stdClass $data, ExceptionFactoryInterface $exceptionFactory): string
    {
        if (property_exists($data, "id") === false || $data->id === "") {
            throw $exceptionFactory->createResourceIdMissingException();
        }

        if (is_string($data->id) === false) {
            throw $exceptionFactory->createResourceIdInvalidException($data->id);
        }

        return $data->id;
    }
}
