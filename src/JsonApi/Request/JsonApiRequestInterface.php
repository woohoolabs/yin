<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request;

use Psr\Http\Message\ServerRequestInterface;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamUnrecognized;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Exception\RequiredTopLevelMembersMissing;
use WoohooLabs\Yin\JsonApi\Exception\TopLevelMemberNotAllowed;
use WoohooLabs\Yin\JsonApi\Exception\TopLevelMembersIncompatible;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToManyRelationship;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToOneRelationship;

interface JsonApiRequestInterface extends ServerRequestInterface
{
    /** Returns the JSON:API document, or null when no body was provided. */
    public function getParsedBody(): ?stdClass;

    /**
     * Validates if the current request's "Content-Type" header conforms to the JSON:API schema.
     * @throws MediaTypeUnsupported|JsonApiExceptionInterface
     */
    public function validateContentTypeHeader(): void;

    /**
     * Validates if the current request's "Accept" header conforms to the JSON:API schema.
     * @throws MediaTypeUnacceptable|JsonApiExceptionInterface
     */
    public function validateAcceptHeader(): void;

    /**
     * Validates if the current request's query parameters conform to the JSON:API schema.
     *
     * According to the JSON:API specification "Implementation specific query parameters MUST
     * adhere to the same constraints as member names with the additional requirement that they
     * MUST contain at least one non a-z character (U+0061 to U+007A)".
     * @throws QueryParamUnrecognized|JsonApiExceptionInterface
     */
    public function validateQueryParams(): void;

    /**
     * Validates if the current request's top-level members conform to the JSON:API schema.
     *
     * According to the JSON:API specification:
     * - A document MUST contain at least one of the following top-level members: "data", "errors", "meta".
     * - The members "data" and "errors" MUST NOT coexist in the same document.
     * - The document MAY contain any of these top-level members: "jsonapi", "links", "included"
     * - If a document does not contain a top-level "data" key, the "included" member MUST NOT be present either.
     * @throws RequiredTopLevelMembersMissing|TopLevelMembersIncompatible|TopLevelMemberNotAllowed|RequestBodyInvalidJsonApi|JsonApiExceptionInterface
     */
    public function validateTopLevelMembers(): void;

    /**
     * Returns a list of field names for the given resource type which should be present in the response.
     * @return list<array-key>
     */
    public function getIncludedFields(string $resourceType): array;

    /**
     * Determines if a given field for a given resource type should be present in the response or not.
     */
    public function isIncludedField(string $resourceType, string $field): bool;

    /**
     * Determines if any relationship needs to be included.
     */
    public function hasIncludedRelationships(): bool;

    /**
     * Returns a list of relationship paths for a given parent path which should be included in the response.
     * @return list<string>
     */
    public function getIncludedRelationships(string $baseRelationshipPath): array;

    /**
     * Determines if a given relationship name that is a child of the $baseRelationshipPath should be included
     * in the response.
     * @param array<array-key, mixed> $defaultRelationships
     */
    public function isIncludedRelationship(string $baseRelationshipPath, string $relationshipName, array $defaultRelationships): bool;

    /**
     * Returns the "sort[]" query parameters.
     * @return list<string>
     */
    public function getSorting(): array;

    /**
     * Returns the "page[]" query parameters.
     * @return array<array-key, mixed>
     */
    public function getPagination(): array;

    /**
     * Returns the "filter[]" query parameters.
     * @return array<array-key, mixed>
     */
    public function getFiltering(): array;

    /**
     * Returns the value of the "filter[$param]" query parameter if present or $default value otherwise
     */
    public function getFilteringParam(string $param, mixed $default = null): mixed;

    /**
     * Returns the value of the "$name" query parameter if present or the $default value otherwise.
     */
    public function getQueryParam(string $name, mixed $default = null): mixed;

    /**
     * Returns a new request with the "$name" query parameter.
     */
    public function withQueryParam(string $name, mixed $value): static;

    /**
     * Lists the profiles from the Content-Type header.
     *
     * @return list<string>
     */
    public function getAppliedProfiles(): array;

    public function isProfileApplied(string $profile): bool;

    /**
     * Lists the profiles from the Yin-specific profile query parameter.
     *
     * @return list<string>
     */
    public function getRequiredProfiles(): array;

    public function isProfileRequired(string $profile): bool;

    /**
     * Lists the profiles from the Accept header.
     *
     * @return list<string>
     */
    public function getRequestedProfiles(): array;

    public function isProfileRequested(string $profile): bool;

    /**
     * Returns the primary resource if it is present in the request body, or the $default value otherwise.
     */
    public function getResource(mixed $default = null): mixed;

    /**
     * Returns the "type" of the primary resource if it is present, or the $default value otherwise.
     */
    public function getResourceType(mixed $default = null): mixed;

    /**
     * Returns the "id" of the primary resource if it is present, or the $default value otherwise.
     */
    public function getResourceId(mixed $default = null): mixed;

    /**
     * Returns the attributes object, or null when the member was omitted.
     * @throws JsonApiExceptionInterface
     */
    public function getResourceAttributes(): ?stdClass;

    /** An explicit null still counts as a supplied attribute. */
    public function hasResourceAttribute(string $attribute): bool;

    /**
     * Returns the attribute value, including explicit null. Only an omitted attribute uses the default.
     * @throws JsonApiExceptionInterface
     */
    public function getResourceAttribute(string $attribute, mixed $default = null): mixed;

    /**
     * Returns if the $relationship to-one relationship of the primary resource is present.
     */
    public function hasToOneRelationship(string $relationship): bool;

    /**
     * Returns the $relationship to-one relationship of the primary resource. Missing linkage throws RelationshipNotExists.
     */
    public function getToOneRelationship(string $relationship): ToOneRelationship;

    /**
     * Returns if the $relationship to-many relationship of the primary resource is present.
     */
    public function hasToManyRelationship(string $relationship): bool;

    /**
     * Returns the $relationship to-many relationship of the primary resource. Missing linkage throws RelationshipNotExists.
     */
    public function getToManyRelationship(string $relationship): ToManyRelationship;
}
