<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Examples\User\JsonApi\Resource;

use WoohooLabs\Yin\JsonApi\Schema\Link\Link;
use WoohooLabs\Yin\JsonApi\Schema\Link\ResourceLinks;
use WoohooLabs\Yin\JsonApi\Schema\Resource\AbstractResource;

class ContactResource extends AbstractResource
{
    /**
     * Provides information about the "type" member of the current resource.
     *
     * The method returns the type of the current resource.
     *
     * @param array $contact
     */
    public function getType(mixed $contact): string
    {
        return "contacts";
    }

    /**
     * Provides information about the "id" member of the current resource.
     *
     * The method returns the ID of the current resource which should be a UUID.
     *
     * @param array $contact
     */
    public function getId(mixed $contact): string
    {
        return (string) $contact["id"];
    }

    /**
     * Provides information about the "meta" member of the current resource.
     *
     * The method returns an array of non-standard meta information about the resource. If
     * this array is empty, the member won't appear in the response.
     *
     * @param array $contact
     */
    public function getMeta(mixed $contact): array
    {
        return [];
    }

    /**
     * Provides information about the "links" member of the current resource.
     *
     * The method returns a new ResourceLinks object if you want to provide linkage
     * data about the resource or null if it should be omitted from the response.
     *
     * @param array $contact
     */
    public function getLinks(mixed $contact): ?ResourceLinks
    {
        return ResourceLinks::createWithoutBaseUri(new Link("/contacts/" . $this->getId($contact)));
    }

    /**
     * Returns an array of relationship names which are included in the response by default.
     *
     * @param array $contact
     */
    public function getDefaultIncludedRelationships(mixed $contact): array
    {
        return [];
    }

    /**
     * Provides information about the "attributes" member of the current resource.
     *
     * The method returns an array where the keys signify the attribute names,
     * while the values are callables receiving the domain object as an argument,
     * and they should return the value of the corresponding attribute.
     *
     * @param array $contact
     * @return callable[]
     */
    public function getAttributes(mixed $contact): array
    {
        return [
            $contact["type"] => function (array $contact): string {
                return $contact["value"];
            },
        ];
    }

    /**
     * Provides information about the "relationships" member of the current resource.
     *
     * The method returns an array where the keys signify the relationship names,
     * while the values are callables receiving the domain object as an argument,
     * and they should return a new relationship instance (to-one or to-many).
     *
     * @param array $contact
     * @return callable[]
     */
    public function getRelationships(mixed $contact): array
    {
        return [];
    }
}
