<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\InclusionUnrecognized;

class InclusionUnrecognizedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException([]);

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetIncludes(): void
    {
        $exception = $this->createException(["a", "b", "c"]);

        $includes = $exception->getUnrecognizedIncludes();

        $this->assertEquals(["a", "b", "c"], $includes);
    }

    /**
     * @param array<string> $includes
     */
    private function createException(array $includes): InclusionUnrecognized
    {
        return new InclusionUnrecognized($includes);
    }
}
