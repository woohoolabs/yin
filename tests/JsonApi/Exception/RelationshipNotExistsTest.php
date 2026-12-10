<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\RelationshipNotExists;

class RelationshipNotExistsTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException();

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("404", $errors[0]->getStatus());
    }

    public function testGetRelationship(): void
    {
        $exception = $this->createException("rel");

        $relationship = $exception->getRelationship();

        $this->assertSame("rel", $relationship);
    }

    private function createException(string $relationship = ""): RelationshipNotExists
    {
        return new RelationshipNotExists($relationship);
    }
}
