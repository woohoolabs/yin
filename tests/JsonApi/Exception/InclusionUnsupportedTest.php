<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\InclusionUnsupported;

class InclusionUnsupportedTest extends TestCase
{
    public function testGetMessage(): void
    {
        $exception = $this->createException();
        $this->assertSame("Inclusion is not supported!", $exception->getMessage());
    }

    public function testGetErrors(): void
    {
        $exception = $this->createException();

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    private function createException(): InclusionUnsupported
    {
        return new InclusionUnsupported();
    }
}
