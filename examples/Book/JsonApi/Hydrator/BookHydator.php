<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Examples\Book\JsonApi\Hydrator;

use WoohooLabs\Yin\Examples\Book\JsonApi\Resource\BookResource;
use WoohooLabs\Yin\Examples\Book\Repository\BookRepository;
use WoohooLabs\Yin\Examples\Utils\Uuid;
use WoohooLabs\Yin\JsonApi\Exception\ClientGeneratedIdAlreadyExists;
use WoohooLabs\Yin\JsonApi\Exception\ClientGeneratedIdNotSupported;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Hydrator\AbstractHydrator;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToManyRelationship;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToOneRelationship;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;

use function array_map;
use function is_int;
use function is_string;

class BookHydator extends AbstractHydrator
{
    /**
     * Determines which resource types can be accepted by the hydrator.
     *
     * The method should return an array of acceptable resource types. When such a resource is received for hydration
     * which can't be accepted (its type doesn't match the acceptable types of the hydrator), a ResourceTypeUnacceptable
     * exception will be raised.
     *
     * @return list<string>
     */
    protected function getAcceptedTypes(): array
    {
        return [BookResource::TYPE];
    }

    /**
     * Validates a client-generated ID.
     *
     * If the $clientGeneratedId is not a valid ID for the domain object, then
     * the appropriate exception should be thrown: if it is not well-formed then
     * a ClientGeneratedIdNotSupported exception can be raised, if the ID already
     * exists then a ClientGeneratedIdAlreadyExists exception can be thrown.
     *
     * @throws ClientGeneratedIdNotSupported|JsonApiExceptionInterface
     * @throws ClientGeneratedIdAlreadyExists|JsonApiExceptionInterface
     */
    protected function validateClientGeneratedId(
        string $clientGeneratedId,
        JsonApiRequestInterface $request,
        ExceptionFactoryInterface $exceptionFactory
    ): void {
        if ($clientGeneratedId !== "") {
            throw $exceptionFactory->createClientGeneratedIdNotSupportedException($request, $clientGeneratedId);
        }
    }

    /**
     * Produces a new ID for the domain objects.
     *
     * UUID-s are preferred according to the JSON:API specification.
     */
    protected function generateId(): string
    {
        return Uuid::generate();
    }

    /**
     * Sets the given ID for the domain object.
     *
     * The method mutates the domain object and sets the given ID for it.
     * If it is an immutable object or an array the whole, updated domain
     * object can be returned.
     *
     * @param array $book
     * @return array<array-key, mixed>
     */
    protected function setId(mixed $book, string $id): array
    {
        $book["id"] = $id;

        return $book;
    }

    /**
     * You can validate the request.
     *
     * @throws JsonApiExceptionInterface
     */
    protected function validateRequest(JsonApiRequestInterface $request): void
    {
        $attributes = $request->getResourceAttributes();
        $errors = [];
        if ($request->hasResourceAttribute("title")) {
            if (is_string($attributes->title) === false) {
                $errors[] = ["property" => "/data/attributes/title", "message" => "The title must be a string"];
            }
        } elseif ($request->getMethod() === "POST") {
            $errors[] = ["property" => $attributes === null ? "/data" : "/data/attributes", "message" => "The title is required"];
        }

        if ($request->hasResourceAttribute("pages") && is_int($attributes->pages) === false) {
            $errors[] = ["property" => "/data/attributes/pages", "message" => "The page count must be an integer"];
        }

        if ($errors !== []) {
            throw new RequestBodyInvalidJsonApi($request, $errors, false);
        }
    }

    /**
     * Provides the attribute hydrators.
     *
     * The method returns an array of attribute hydrators, where a hydrator is a key-value pair:
     * the key is the specific attribute name which comes from the request and the value is a
     * callable which hydrates the given attribute.
     * These callables receive the domain object (which will be hydrated), the value of the
     * currently processed attribute, the request data object (stdClass) and the name of the attribute
     * to be hydrated as their arguments, and they should mutate the state of the domain object.
     * If it is an immutable object or an array (and passing by reference isn't used),
     * the callable should return the domain object.
     *
     * @param array $book
     * @return array<string, callable>
     */
    protected function getAttributeHydrator(mixed $book): array
    {
        return [
            "title" => function (array $book, string $attribute): array {
                $book["title"] = $attribute;
                return $book;
            },
            "pages" => function (array &$book, int $attribute): void {
                $book["pages"] = $attribute;
            },
        ];
    }

    /**
     * Provides the relationship hydrators.
     *
     * The method returns an array of relationship hydrators, where a hydrator is a key-value pair:
     * the key is the specific relationship name which comes from the request and the value is a
     * callable which hydrate the previous relationship.
     * These callables receive the domain object (which will be hydrated), an object representing the
     * currently processed relationship (it can be a ToOneRelationship or a ToManyRelationship
     * object), the "data" part of the request and the relationship name as their arguments, and
     * they should mutate the state of the domain object.
     * If it is an immutable object or an array (and passing by reference isn't used),
     * the callable should return the domain object.
     *
     * @param array $book
     * @return array<string, callable>
     */
    protected function getRelationshipHydrator(mixed $book): array
    {
        return [
            "authors" => function (array $book, ToManyRelationship $authors): array {
                if ($authors->isEmpty()) {
                    $book["authors"] = [];
                } else {
                    $book["authors"] = BookRepository::getAuthors(array_map("intval", $authors->getResourceIdentifierIds()));
                }

                return $book;
            },
            "publisher" => function (array &$book, ToOneRelationship $publisher): void {
                if ($publisher->isEmpty()) {
                    $book["publisher"] = null;
                } else {
                    $book["publisher"] = BookRepository::getPublisher((int) $publisher->getResourceIdentifier()->getId());
                }
            },
        ];
    }
}
