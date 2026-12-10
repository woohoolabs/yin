<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Exception;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;

class QueryParamMalformed extends AbstractJsonApiException
{
    protected string $malformedQueryParam;

    protected mixed $malformedQueryParamValue = null;

    public function __construct(string $malformedQueryParam, mixed $malformedQueryParamValue)
    {
        parent::__construct("Query parameter '$malformedQueryParam' is malformed!", 400);
        $this->malformedQueryParam = $malformedQueryParam;
        $this->malformedQueryParamValue = $malformedQueryParamValue;
    }

    protected function getErrors(): array
    {
        return [
            Error::create()
                ->setStatus("400")
                ->setCode("QUERY_PARAM_MALFORMED")
                ->setTitle("Query parameter is malformed")
                ->setDetail("Query parameter '$this->malformedQueryParam' is malformed!")
                ->setSource(ErrorSource::fromParameter($this->malformedQueryParam)),
        ];
    }

    public function getMalformedQueryParam(): string
    {
        return $this->malformedQueryParam;
    }

    public function getMalformedQueryParamValue(): mixed
    {
        return $this->malformedQueryParamValue;
    }
}
