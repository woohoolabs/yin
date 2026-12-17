<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema;

use stdClass;
use TypeError;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;

use function get_object_vars;
use function gettype;
use function is_array;
use function is_string;

class ResourceIdentifier
{
    use MetaTrait;

    private ?string $type = null;

    private ?string $id = null;

    public static function fromObject(stdClass $identifier, ExceptionFactoryInterface $exceptionFactory): ResourceIdentifier
    {
        $members = get_object_vars($identifier);
        if (($members["meta"] ?? null) instanceof stdClass) {
            $members["meta"] = get_object_vars($members["meta"]);
        }
        return self::fromArray($members, $exceptionFactory);
    }

    /**
     * @param array<array-key, mixed> $array
     * @throws JsonApiExceptionInterface
     */
    public static function fromArray(array $array, ExceptionFactoryInterface $exceptionFactory): ResourceIdentifier
    {
        if (isset($array["type"]) === false || $array["type"] === "") {
            throw $exceptionFactory->createResourceIdentifierTypeMissingException($array);
        }

        if (is_string($array["type"]) === false) {
            throw $exceptionFactory->createResourceIdentifierTypeInvalidException(gettype($array["type"]));
        }

        if (isset($array["id"]) === false || $array["id"] === "") {
            throw $exceptionFactory->createResourceIdentifierIdMissingException($array);
        }

        if (is_string($array["id"]) === false) {
            throw $exceptionFactory->createResourceIdentifierIdInvalidException(gettype($array["id"]));
        }

        $resourceIdentifier = new self();
        $resourceIdentifier->setType($array["type"]);
        $resourceIdentifier->setId($array["id"]);
        if (isset($array["meta"]) && is_array($array["meta"])) {
            $resourceIdentifier->setMeta($array["meta"]);
        }

        return $resourceIdentifier;
    }

    public function getType(): string
    {
        return $this->type ?? throw new TypeError("The resource identifier type has not been set");
    }

    public function setType(string $type): ResourceIdentifier
    {
        $this->type = $type;

        return $this;
    }

    public function getId(): string
    {
        return $this->id ?? throw new TypeError("The resource identifier ID has not been set");
    }

    public function setId(string $id): ResourceIdentifier
    {
        $this->id = $id;

        return $this;
    }
}
