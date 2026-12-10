<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ClientGeneratedIdNotSupported;

class ClientGeneratedIdNotSupportedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("1");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("403", $errors[0]->getStatus());
    }

    public function testGetClientGeneratedId(): void
    {
        $exception = $this->createException("1");

        $id = $exception->getClientGeneratedId();

        $this->assertSame("1", $id);
    }

    private function createException(string $id): ClientGeneratedIdNotSupported
    {
        return new ClientGeneratedIdNotSupported($id);
    }
}
