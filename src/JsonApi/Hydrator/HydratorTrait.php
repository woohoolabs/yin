<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Hydrator;

use Closure;
use ReflectionFunction;
use ReflectionNamedType;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Exception\RelationshipTypeInappropriate;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToManyRelationship;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToOneRelationship;
use WoohooLabs\Yin\JsonApi\Negotiation\ResourceValidation;
use WoohooLabs\Yin\JsonApi\Schema\ResourceIdentifier;

use function property_exists;

trait HydratorTrait
{
    /**
     * Determines which resource types can be accepted by the hydrator.
     *
     * The method should return an array of acceptable resource types. When such a resource is received for hydration
     * which can't be accepted (its type doesn't match the acceptable types of the hydrator), a ResourceTypeUnacceptable
     * exception will be raised.
     * @return list<string>
     */
    abstract protected function getAcceptedTypes(): array;

    /**
     * Provides the attribute hydrators.
     *
     * The method returns an array of attribute hydrators, where a hydrator is a key-value pair:
     * the key is the specific attribute name which comes from the request and the value is a
     * callable which hydrates the given attribute.
     * These callables receive the domain object (which will be hydrated), the value of the
     * currently processed attribute, the resource object (stdClass) and the name of the attribute
     * to be hydrated as their arguments, and they should mutate the state of the domain object.
     * If it is an immutable object or an array (and passing by reference isn't used),
     * the callable should return the domain object.
     * @return array<string, callable>
     */
    abstract protected function getAttributeHydrator(mixed $domainObject): array;

    /**
     * Provides the relationship hydrators.
     *
     * The method returns an array of relationship hydrators, where a hydrator is a key-value pair:
     * the key is the specific relationship name which comes from the request and the value is an
     * callable which hydrate the previous relationship.
     * These callables receive the domain object (which will be hydrated), an object representing the
     * currently processed relationship (it can be a ToOneRelationship or a ToManyRelationship
     * object), the primary data (stdClass, list of identifiers or null) and the relationship name, and
     * they should mutate the state of the domain object.
     * If it is an immutable object or an array (and passing by reference isn't used),
     * the callable should return the domain object.
     * @return array<string, callable>
     */
    abstract protected function getRelationshipHydrator(mixed $domainObject): array;

    /**
     * @throws JsonApiExceptionInterface
     */
    protected function validateType(stdClass $data, ExceptionFactoryInterface $exceptionFactory): void
    {
        ResourceValidation::validateType($data, $this->getAcceptedTypes(), $exceptionFactory);
    }

    protected function hydrateAttributes(mixed $domainObject, stdClass $data): mixed
    {
        $attributes = $data->attributes ?? null;
        if ($attributes instanceof stdClass === false) {
            return $domainObject;
        }

        $attributeHydrator = $this->getAttributeHydrator($domainObject);
        foreach ($attributeHydrator as $attribute => $hydrator) {
            if (property_exists($attributes, $attribute) === false) {
                continue;
            }

            $result = $hydrator($domainObject, $attributes->$attribute, $data, $attribute);
            if ($result) {
                $domainObject = $result;
            }
        }

        return $domainObject;
    }

    protected function hydrateRelationships(mixed $domainObject, stdClass $data, ExceptionFactoryInterface $exceptionFactory): mixed
    {
        $relationships = $data->relationships ?? null;
        if ($relationships instanceof stdClass === false) {
            return $domainObject;
        }

        $relationshipHydrator = $this->getRelationshipHydrator($domainObject);
        foreach ($relationshipHydrator as $relationship => $hydrator) {
            if (isset($relationships->$relationship) === false) {
                continue;
            }

            $domainObject = $this->doHydrateRelationship(
                $domainObject,
                $relationship,
                $hydrator,
                $exceptionFactory,
                $relationships->$relationship,
                $data
            );
        }

        return $domainObject;
    }

    /**
     * @param stdClass|list<stdClass>|null $data
     */
    protected function doHydrateRelationship(
        mixed $domainObject,
        string $relationshipName,
        callable $hydrator,
        ExceptionFactoryInterface $exceptionFactory,
        stdClass $relationshipData,
        stdClass|array|null $data
    ): mixed {
        $relationshipObject = $this->createRelationship(
            $relationshipData,
            $exceptionFactory
        );

        if ($relationshipObject !== null) {
            $result = $this->getRelationshipHydratorResult(
                $relationshipName,
                $hydrator,
                $domainObject,
                $relationshipObject,
                $data,
                $exceptionFactory
            );

            if ($result !== null) {
                $domainObject = $result;
            }
        }

        return $domainObject;
    }

    /**
     * @param stdClass|list<stdClass>|null $data
     * @throws RelationshipTypeInappropriate|JsonApiExceptionInterface
     */
    protected function getRelationshipHydratorResult(
        string $relationshipName,
        callable $hydrator,
        mixed $domainObject,
        ToOneRelationship|ToManyRelationship $relationshipObject,
        stdClass|array|null $data,
        ExceptionFactoryInterface $exceptionFactory
    ): mixed {
        // Checking if the current and expected relationship types match
        $relationshipType = $this->getRelationshipType($relationshipObject);
        $expectedRelationshipType = $this->getRelationshipType($this->getArgumentTypeHintFromCallable($hydrator));
        if ($expectedRelationshipType !== "" && $relationshipType !== $expectedRelationshipType) {
            throw $exceptionFactory->createRelationshipTypeInappropriateException(
                $relationshipName,
                $relationshipType,
                $expectedRelationshipType
            );
        }

        // Returning if the hydrator returns the hydrated domain object
        $value = $hydrator($domainObject, $relationshipObject, $data, $relationshipName);
        if ($value) {
            return $value;
        }

        // Returning the domain object which was mutated but not returned by the hydrator
        return $domainObject;
    }

    protected function getArgumentTypeHintFromCallable(callable $callable): ?string
    {
        $reflection = new ReflectionFunction(Closure::fromCallable($callable));
        $arguments = $reflection->getParameters();
        $type = isset($arguments[1]) ? $arguments[1]->getType() : null;

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        return $type->getName();
    }

    protected function getRelationshipType(object|string|null $object): string
    {
        if ($object instanceof ToOneRelationship || $object === ToOneRelationship::class) {
            return "to-one";
        }

        if ($object instanceof ToManyRelationship || $object === ToManyRelationship::class) {
            return "to-many";
        }

        return "";
    }

    private function createRelationship(stdClass $relationship, ExceptionFactoryInterface $exceptionFactory): ToOneRelationship|ToManyRelationship|null
    {
        if (property_exists($relationship, "data") === false) {
            return null;
        }
        if ($relationship->data === null) {
            return new ToOneRelationship();
        }
        if ($relationship->data instanceof stdClass) {
            return new ToOneRelationship(ResourceIdentifier::fromObject($relationship->data, $exceptionFactory));
        }

        $result = new ToManyRelationship();
        foreach ($relationship->data as $identifier) {
            $result->addResourceIdentifier(ResourceIdentifier::fromObject($identifier, $exceptionFactory));
        }
        return $result;
    }
}
