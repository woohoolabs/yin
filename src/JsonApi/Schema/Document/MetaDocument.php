<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Document;

use WoohooLabs\Yin\JsonApi\Schema\JsonApiObject;
use WoohooLabs\Yin\JsonApi\Schema\Link\DocumentLinks;

final readonly class MetaDocument implements DocumentInterface
{
    /** @param array<array-key, mixed> $meta */
    public function __construct(
        private array $meta = [],
        private ?DocumentLinks $links = null,
        private ?JsonApiObject $jsonApi = null
    ) {
    }

    /** @return array<array-key, mixed> */
    public function getMeta(): array
    {
        return $this->meta;
    }

    public function getLinks(): ?DocumentLinks
    {
        return $this->links;
    }

    public function getJsonApi(): ?JsonApiObject
    {
        return $this->jsonApi;
    }
}
