<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\SortParamUnrecognized;

class SortParamUnrecognizedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetSortParam(): void
    {
        $exception = $this->createException("param");

        $sortParam = $exception->getSortParam();

        $this->assertSame("param", $sortParam);
    }

    private function createException(string $sortParam): SortParamUnrecognized
    {
        return new SortParamUnrecognized($sortParam);
    }
}
