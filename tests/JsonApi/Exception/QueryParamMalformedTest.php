<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamMalformed;

class QueryParamMalformedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("", "");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetQueryParam(): void
    {
        $exception = $this->createException("sort", ["field" => "value"]);

        $this->assertSame("sort", $exception->getMalformedQueryParam());
        $this->assertEquals(["field" => "value"], $exception->getMalformedQueryParamValue());
    }

    /**
     * @param mixed $queryParamValue
     */
    private function createException(string $queryParam, $queryParamValue): QueryParamMalformed
    {
        return new QueryParamMalformed($queryParam, $queryParamValue);
    }
}
