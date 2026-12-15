<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;

class ResourceIdMismatch extends AbstractJsonApiException
{
    public function __construct(
        protected string $currentId,
        protected string $expectedId
    ) {
        parent::__construct("The resource ID does not match the target endpoint.", 409);
    }

    protected function getErrors(): array
    {
        return [
            Error::create()
                ->setStatus("409")
                ->setCode("RESOURCE_ID_MISMATCH")
                ->setTitle("Resource ID mismatch")
                ->setDetail($this->getMessage())
                ->setSource(ErrorSource::fromPointer("/data/id")),
        ];
    }

    public function getCurrentId(): string
    {
        return $this->currentId;
    }

    public function getExpectedId(): string
    {
        return $this->expectedId;
    }
}
