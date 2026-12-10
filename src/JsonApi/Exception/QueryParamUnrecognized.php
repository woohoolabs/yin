<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;

class QueryParamUnrecognized extends AbstractJsonApiException
{
    public function __construct(
        protected string $unrecognizedQueryParam
    ) {
        parent::__construct("Query parameter '$unrecognizedQueryParam' can't be recognized!", 400);
    }

    protected function getErrors(): array
    {
        return [
            Error::create()
                ->setStatus("400")
                ->setCode("QUERY_PARAM_UNRECOGNIZED")
                ->setTitle("Query parameter is unrecognized")
                ->setDetail("Query parameter '$this->unrecognizedQueryParam' can't be recognized by the endpoint!")
                ->setSource(ErrorSource::fromParameter($this->unrecognizedQueryParam)),
        ];
    }

    public function getUnrecognizedQueryParam(): string
    {
        return $this->unrecognizedQueryParam;
    }
}
