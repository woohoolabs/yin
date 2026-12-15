<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ResourceNotFound;

class ResourceNotFoundTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException();

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertSame("The requested resource is not found", $exception->getMessage());
        $this->assertCount(1, $errors);
        $this->assertSame($exception->getMessage(), $errors[0]->getDetail());
        $this->assertSame("404", $errors[0]->getStatus());
    }

    private function createException(): ResourceNotFound
    {
        return new ResourceNotFound();
    }
}
