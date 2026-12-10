<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;

class RelationshipNotExists extends AbstractJsonApiException
{
    public function __construct(
        protected string $relationship
    ) {
        parent::__construct("The requested relationship '$relationship' does not exist!", 404);
    }

    protected function getErrors(): array
    {
        return [
            Error::create()
                ->setStatus("404")
                ->setCode("RELATIONSHIP_NOT_EXISTS")
                ->setTitle("The requested relationship does not exist!")
                ->setDetail($this->getMessage()),
        ];
    }

    public function getRelationship(): string
    {
        return $this->relationship;
    }
}
