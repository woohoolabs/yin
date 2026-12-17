<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request;

use Psr\Http\Message\ServerRequestInterface;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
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
use WoohooLabs\Yin\JsonApi\Negotiation\ResourceValidation;
use WoohooLabs\Yin\JsonApi\Schema\ResourceIdentifier;
use WoohooLabs\Yin\JsonApi\Serializer\DeserializerInterface;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

use function array_flip;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_shift;
use function array_values;
use function explode;
use function in_array;
use function is_array;
use function is_object;
use function is_string;
use function preg_match;
use function preg_replace;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function trim;

class JsonApiRequest extends AbstractRequest implements JsonApiRequestInterface
{
    /**
     * @var array<array-key, array<array-key, int>>|null
     */
    protected ?array $includedFields = null;

    /**
     * @var array<array-key, array<array-key, string>>|null
     */
    protected ?array $includedRelationships = null;

    /**
     * @var list<string>|null
     */
    protected ?array $sorting = null;

    /**
     * @var array<array-key, mixed>|null
     */
    protected ?array $pagination = null;

    /**
     * @var array<array-key, mixed>|null
     */
    protected ?array $filtering = null;

    /**
     * @var array<string, array<array-key, string>>
     */
    protected array $profiles = [];

    public function __construct(
        ServerRequestInterface $request,
        protected ExceptionFactoryInterface $exceptionFactory,
        ?DeserializerInterface $deserializer = null
    ) {
        parent::__construct($request, $deserializer ?? new JsonDeserializer());
    }

    /**
     * Validates if the current request's Content-Type header conforms to the JSON:API schema.
     *
     * @throws MediaTypeUnsupported|JsonApiExceptionInterface
     */
    public function validateContentTypeHeader(): void
    {
        if ($this->isValidMediaTypeHeader("content-type") === false) {
            throw $this->exceptionFactory->createMediaTypeUnsupportedException(
                $this,
                $this->getHeaderLine("content-type")
            );
        }
    }

    /**
     * Validates if the current request's Accept header conforms to the JSON:API schema.
     *
     * @throws MediaTypeUnacceptable|JsonApiExceptionInterface
     */
    public function validateAcceptHeader(): void
    {
        if ($this->isValidMediaTypeHeader("accept") === false) {
            throw $this->exceptionFactory->createMediaTypeUnacceptableException($this, $this->getHeaderLine("accept"));
        }
    }

    /**
     * Validates if the current request's query parameters conform to the JSON:API schema.
     *
     * According to the JSON:API specification "Implementation specific query parameters MUST
     * adhere to the same constraints as member names with the additional requirement that they
     * MUST contain at least one non a-z character (U+0061 to U+007A)".
     *
     * @throws QueryParamUnrecognized|JsonApiExceptionInterface
     */
    public function validateQueryParams(): void
    {
        foreach ($this->getQueryParams() as $queryParamName => $queryParamValue) {
            if (
                preg_match("/^([a-z]+)$/", (string) $queryParamName) === 1 &&
                in_array($queryParamName, ["fields", "include", "sort", "page", "filter", "profile"], true) === false
            ) {
                throw $this->exceptionFactory->createQueryParamUnrecognizedException($this, $queryParamName);
            }
        }
    }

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
    public function validateTopLevelMembers(): void
    {
        $body = $this->getParsedBody();
        if ($body === null) {
            return;
        }

        $body = (array) $body;

        $hasData = array_key_exists("data", $body);
        $hasErrors = array_key_exists("errors", $body);
        $hasMeta = array_key_exists("meta", $body);
        if (!$hasData && !$hasErrors && !$hasMeta) {
            throw $this->exceptionFactory->createRequiredTopLevelMembersMissingException($this);
        }

        if ($hasData && $hasErrors) {
            throw $this->exceptionFactory->createTopLevelMembersIncompatibleException($this);
        }

        if (!$hasData && array_key_exists("included", $body)) {
            throw $this->exceptionFactory->createTopLevelMemberNotAllowedException($this);
        }

        $errors = [];
        if ($hasMeta && !is_object($body["meta"]) && !is_array($body["meta"])) {
            $errors[] = ["property" => "/meta", "message" => "The meta member must be an object"];
        }

        if ($hasErrors && (!is_array($body["errors"]) || !array_is_list($body["errors"]))) {
            $errors[] = ["property" => "/errors", "message" => "The errors member must be an array"];
        }

        if ($errors !== []) {
            throw $this->exceptionFactory->createRequestBodyInvalidJsonApiException($this, $errors, false);
        }
    }

    protected function isValidMediaTypeHeader(string $headerName): bool
    {
        return $this->negotiateProfiles($headerName) !== null;
    }

    /**
     * The selected profile parameter, or null when every JSON:API alternative is unacceptable.
     */
    private function negotiateProfiles(string $headerName): ?string
    {
        $accept = $headerName === "accept";
        $found = false;
        $bestQuality = 0.0;
        $selected = null;

        foreach ($this->splitHeader($this->getHeaderLine($headerName), ",") as $range) {
            $parts = $this->splitHeader($range, ";");
            if (strtolower(trim(array_shift($parts))) !== "application/vnd.api+json") {
                continue;
            }

            $found = true;
            $quality = 1.0;
            $profile = "";
            foreach ($parts as $parameter) {
                if (trim($parameter) === "") {
                    continue;
                }

                [$name, $value] = explode("=", $parameter, 2) + [1 => ""];
                $name = strtolower(trim($name));
                $value = trim($value);
                if ($name === "profile") {
                    $profile = $value;
                    if (str_starts_with($value, '"') && str_ends_with($value, '"')) {
                        $profile = preg_replace('/\\\\(.)/s', '$1', substr($value, 1, -1)) ?? "";
                    }
                } elseif ($accept && $name === "q" && preg_match('/^(?:0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?)$/D', $value) === 1) {
                    $quality = (float) $value;
                } else {
                    // Yin implements the base media type, with profiles and no extensions.
                    if (!$accept) {
                        return null;
                    }
                    continue 2;
                }
            }

            if (!$accept || $quality > $bestQuality) {
                $selected = $profile;
                $bestQuality = $quality;
            }
        }

        return $found ? $selected : "";
    }

    /** @return non-empty-list<string> */
    private function splitHeader(string $value, string $delimiter): array
    {
        $parts = [];
        $start = 0;
        $quoted = false;
        $length = strlen($value);
        for ($i = 0; $i < $length; ++$i) {
            $char = $value[$i];
            if ($quoted && $char === "\\") {
                ++$i;
            } elseif ($char === '"') {
                $quoted = !$quoted;
            } elseif (!$quoted && $char === $delimiter) {
                $parts[] = substr($value, $start, $i - $start);
                $start = $i + 1;
            }
        }
        $parts[] = substr($value, $start);

        return $parts;
    }

    protected function setAppliedProfiles(): void
    {
        $this->setHeaderProfiles("applied", "content-type");
    }

    protected function setRequestedProfiles(): void
    {
        $this->setHeaderProfiles("requested", "accept");
    }

    protected function setRequiredProfiles(): void
    {
        $this->setQueryParamProfiles("required", "profile");
    }

    protected function setHeaderProfiles(string $key, string $headerName): void
    {
        $this->profiles[$key] = $this->indexProfiles($this->negotiateProfiles($headerName) ?? "");
    }

    protected function setQueryParamProfiles(string $key, string $queryParamName): void
    {
        $queryParam = $this->getQueryParam($queryParamName, "");

        if (is_string($queryParam) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, $queryParamName, $queryParam);
        }

        $queryParam = trim($queryParam);
        if ($queryParam === "") {
            $this->profiles[$key] = [];
            return;
        }

        $this->profiles[$key] = $this->indexProfiles($queryParam);
    }

    /**
     * @return array<array-key, string>
     */
    private function indexProfiles(string $profiles): array
    {
        $indexed = [];
        foreach (explode(" ", $profiles) as $profile) {
            if ($profile !== "") {
                $indexed[$profile] = $profile;
            }
        }

        return $indexed;
    }

    /**
     * @return list<string>
     */
    public function getRequestedProfiles(): array
    {
        if (isset($this->profiles["requested"]) === false) {
            $this->setRequestedProfiles();
        }

        return array_values($this->profiles["requested"]);
    }

    public function isProfileRequested(string $profile): bool
    {
        if (isset($this->profiles["requested"]) === false) {
            $this->setRequestedProfiles();
        }

        return isset($this->profiles["requested"][$profile]);
    }

    /**
     * @return list<string>
     */
    public function getRequiredProfiles(): array
    {
        if (isset($this->profiles["required"]) === false) {
            $this->setRequiredProfiles();
        }

        return array_values($this->profiles["required"]);
    }

    public function isProfileRequired(string $profile): bool
    {
        if (isset($this->profiles["required"]) === false) {
            $this->setRequiredProfiles();
        }

        return isset($this->profiles["required"][$profile]);
    }

    /**
     * @return list<string>
     */
    public function getAppliedProfiles(): array
    {
        if (isset($this->profiles["applied"]) === false) {
            $this->setAppliedProfiles();
        }

        return array_values($this->profiles["applied"]);
    }

    public function isProfileApplied(string $profile): bool
    {
        if (isset($this->profiles["applied"]) === false) {
            $this->setAppliedProfiles();
        }

        return isset($this->profiles["applied"][$profile]);
    }

    /**
     * @return array<array-key, array<array-key, int>>
     */
    protected function setIncludedFields(): array
    {
        $includedFields = [];
        $fields = $this->getQueryParam("fields", []);
        if (is_array($fields) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, "fields", $fields);
        }

        foreach ($fields as $resourceType => $resourceFields) {
            if (is_string($resourceFields) === false) {
                throw $this->exceptionFactory->createQueryParamMalformedException($this, "fields", $fields);
            }

            $includedFields[$resourceType] = array_flip(explode(",", $resourceFields));
        }

        return $includedFields;
    }

    /**
     * Returns a list of field names for the given resource type which should be present in the response.
     */
    public function getIncludedFields(string $resourceType): array
    {
        if ($this->includedFields === null) {
            $this->includedFields = $this->setIncludedFields();
        }

        return isset($this->includedFields[$resourceType]) ? array_keys($this->includedFields[$resourceType]) : [];
    }

    /**
     * Determines if a given field for a given resource type should be present in the response or not.
     */
    public function isIncludedField(string $resourceType, string $field): bool
    {
        if ($this->includedFields === null) {
            $this->includedFields = $this->setIncludedFields();
        }

        if (array_key_exists($resourceType, $this->includedFields) === false) {
            return true;
        }

        if (isset($this->includedFields[$resourceType][""])) {
            return false;
        }

        return isset($this->includedFields[$resourceType][$field]);
    }

    protected function setIncludedRelationships(): void
    {
        $this->includedRelationships = [];

        $includeQueryParam = $this->getQueryParam("include", "");

        if (is_string($includeQueryParam) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, "include", $includeQueryParam);
        }

        if ($includeQueryParam === "") {
            return;
        }

        $relationshipNames = explode(",", $includeQueryParam);
        foreach ($relationshipNames as $relationship) {
            $relationship = ".$relationship.";
            $length = strlen($relationship);
            $dot1 = 0;

            while ($dot1 < $length - 1) {
                $pos = strpos($relationship, ".", $dot1 + 1);
                $dot2 = $pos !== false ? $pos : 0;
                $path = substr($relationship, 1, $dot1 > 0 ? $dot1 - 1 : 0);
                $name = substr($relationship, $dot1 + 1, $dot2 - $dot1 - 1);

                if (isset($this->includedRelationships[$path]) === false) {
                    $this->includedRelationships[$path] = [];
                }
                $this->includedRelationships[$path][$name] = $name;

                $dot1 = $dot2;
            }
        }
    }

    /**
     * Determines if any relationship needs to be included.
     */
    public function hasIncludedRelationships(): bool
    {
        if ($this->includedRelationships === null) {
            $this->setIncludedRelationships();
        }

        return empty($this->includedRelationships) === false;
    }

    /**
     * Returns a list of relationship paths for a given parent path which should be included in the response.
     */
    public function getIncludedRelationships(string $baseRelationshipPath): array
    {
        if ($this->includedRelationships === null) {
            $this->setIncludedRelationships();
        }

        if (isset($this->includedRelationships[$baseRelationshipPath])) {
            return array_values($this->includedRelationships[$baseRelationshipPath]);
        }

        return [];
    }

    /**
     * Determines if a given relationship name that is a child of the $baseRelationshipPath should be included
     * in the response.
     */
    public function isIncludedRelationship(
        string $baseRelationshipPath,
        string $relationshipName,
        array $defaultRelationships
    ): bool {
        if ($this->includedRelationships === null) {
            $this->setIncludedRelationships();
        }

        if ($this->getQueryParam("include") === "") {
            return false;
        }

        if (empty($this->includedRelationships) && array_key_exists($relationshipName, $defaultRelationships)) {
            return true;
        }

        return isset($this->includedRelationships[$baseRelationshipPath][$relationshipName]);
    }

    /**
     * Returns the "sort[]" query parameters.
     */
    public function getSorting(): array
    {
        if ($this->sorting === null) {
            $this->sorting = $this->setSorting();
        }

        return $this->sorting;
    }

    /**
     * @return list<string>
     */
    protected function setSorting(): array
    {
        $sortingQueryParam = $this->getQueryParam("sort", "");
        if (is_string($sortingQueryParam) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, "sort", $sortingQueryParam);
        }

        if ($sortingQueryParam === "") {
            return [];
        }

        return explode(",", $sortingQueryParam);
    }

    /**
     * Returns the "page[]" query parameters.
     */
    public function getPagination(): array
    {
        if ($this->pagination === null) {
            $this->pagination = $this->setPagination();
        }

        return $this->pagination;
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function setPagination(): array
    {
        $pagination = $this->getQueryParam("page", []);

        if (is_array($pagination) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, "page", $pagination);
        }

        return $pagination;
    }

    /**
     * Returns the "filter[]" query parameters.
     */
    public function getFiltering(): array
    {
        if ($this->filtering === null) {
            $this->filtering = $this->setFiltering();
        }

        return $this->filtering;
    }

    public function getFilteringParam(string $param, mixed $default = null): mixed
    {
        $filtering = $this->getFiltering();

        return $filtering[$param] ?? $default;
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function setFiltering(): array
    {
        $filtering = $this->getQueryParam("filter", []);

        if (is_array($filtering) === false) {
            throw $this->exceptionFactory->createQueryParamMalformedException($this, "filter", $filtering);
        }

        return $filtering;
    }

    /**
     * Returns the primary resource if it is present in the request body, or the $default value otherwise.
     */
    public function getResource(mixed $default = null): mixed
    {
        $body = (array) $this->getParsedBody();

        return $body["data"] ?? $default;
    }

    /**
     * Returns the "type" of the primary resource if it is present, or the $default value otherwise.
     */
    public function getResourceType(mixed $default = null): mixed
    {
        $data = $this->getResource();

        return $data["type"] ?? $default;
    }

    /**
     * Returns the "id" of the primary resource if it is present, or the $default value otherwise.
     */
    public function getResourceId(mixed $default = null): mixed
    {
        $data = $this->getResource();

        return $data["id"] ?? $default;
    }

    /**
     * Returns the "attributes" of the primary resource.
     */
    public function getResourceAttributes(): array
    {
        $data = $this->getResource();

        if (is_array($data) === false || array_key_exists("attributes", $data) === false) {
            return [];
        }

        ResourceValidation::validateAttributes($data["attributes"], $this, $this->exceptionFactory);
        return $data["attributes"];
    }

    /**
     * Returns the $attribute attribute of the primary resource if it is present, or the $default value otherwise.
     */
    public function getResourceAttribute(string $attribute, mixed $default = null): mixed
    {
        $attributes = $this->getResourceAttributes();

        return array_key_exists($attribute, $attributes) ? $attributes[$attribute] : $default;
    }

    public function hasToOneRelationship(string $relationship): bool
    {
        $data = $this->getResource();

        return isset($data["relationships"][$relationship]) && array_key_exists("data", $data["relationships"][$relationship]);
    }

    /**
     * Returns the $relationship to-one relationship of the primary resource if it is present, or null otherwise.
     */
    public function getToOneRelationship(string $relationship): ToOneRelationship
    {
        $data = $this->getResource();

        // The relationship has to exist in the request and have a data attribute to be valid
        if (isset($data["relationships"][$relationship]) && array_key_exists("data", $data["relationships"][$relationship])) {
            // If the data is null, this request is to clear the relationship, we return an empty relationship
            if ($data["relationships"][$relationship]["data"] === null) {
                return new ToOneRelationship();
            }
            // If the data is set and is not null, we create the relationship with a resource identifier from the request
            return new ToOneRelationship(
                ResourceIdentifier::fromArray($data["relationships"][$relationship]["data"], $this->exceptionFactory)
            );
        }

        throw $this->exceptionFactory->createRelationshipNotExistsException($relationship);
    }

    public function hasToManyRelationship(string $relationship): bool
    {
        $data = $this->getResource();

        return isset($data["relationships"][$relationship]["data"]);
    }

    /**
     * Returns the $relationship to-many relationship of the primary resource if it is present, or null otherwise.
     */
    public function getToManyRelationship(string $relationship): ToManyRelationship
    {
        $data = $this->getResource();

        if (isset($data["relationships"][$relationship]["data"]) === false) {
            throw $this->exceptionFactory->createRelationshipNotExistsException($relationship);
        }

        $resourceIdentifiers = [];
        foreach ($data["relationships"][$relationship]["data"] as $item) {
            $resourceIdentifiers[] = ResourceIdentifier::fromArray($item, $this->exceptionFactory);
        }

        return new ToManyRelationship($resourceIdentifiers);
    }

    protected function headerChanged(string $name): void
    {
        $name = strtolower($name);

        if ($name === "content-type") {
            unset($this->profiles["applied"]);
        }

        if ($name === "accept") {
            unset($this->profiles["requested"]);
        }
    }

    protected function queryParamChanged(string $name): void
    {
        if ($name === "fields") {
            $this->includedFields = null;
        }

        if ($name === "include") {
            $this->includedRelationships = null;
        }

        if ($name === "sort") {
            $this->sorting = null;
        }

        if ($name === "page") {
            $this->pagination = null;
        }

        if ($name === "filter") {
            $this->filtering = null;
        }

        if ($name === "profile") {
            unset($this->profiles["required"]);
        }
    }
}
