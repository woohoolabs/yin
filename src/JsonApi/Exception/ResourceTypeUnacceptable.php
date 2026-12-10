<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;

class ResourceTypeUnacceptable extends AbstractJsonApiException
{
    protected mixed $currentType = null;

    /**
     * @param array<string> $acceptedTypes
     */
    public function __construct(
        mixed $currentType,
        protected array $acceptedTypes
    ) {
        parent::__construct("Resource type '$currentType' is not a string or can't be accepted by the Hydrator!", 409);
        $this->currentType = $currentType;
    }

    public function getErrors(): array
    {
        return [
            Error::create()
                ->setStatus("409")
                ->setCode("RESOURCE_TYPE_UNACCEPTABLE")
                ->setTitle("Resource type is unacceptable")
                ->setDetail("Resource type '$this->currentType' is unacceptable!")
                ->setSource(ErrorSource::fromPointer("/data/type")),
        ];
    }

    public function getCurrentType(): mixed
    {
        return $this->currentType;
    }

    /**
     * @return array<string>
     */
    public function getAcceptedTypes(): array
    {
        return $this->acceptedTypes;
    }
}
