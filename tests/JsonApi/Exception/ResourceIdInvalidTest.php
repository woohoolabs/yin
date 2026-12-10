<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdInvalid;

class ResourceIdInvalidTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
    }

    public function testGetId(): void
    {
        $exception = $this->createException("integer");

        $type = $exception->getType();

        $this->assertSame("integer", $type);
    }

    private function createException(string $type): ResourceIdInvalid
    {
        return new ResourceIdInvalid($type);
    }
}
