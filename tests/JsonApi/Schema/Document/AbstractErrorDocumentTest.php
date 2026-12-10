<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Document;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubErrorDocument;

class AbstractErrorDocumentTest extends TestCase
{
    public function testGetErrorsWhenEmpty(): void
    {
        $errorDocument = $this->createErrorDocument();

        $errors = $errorDocument->getErrors();

        $this->assertEquals([], $errors);
    }

    public function testGetErrors(): void
    {
        $errorDocument = $this->createErrorDocument()
            ->addError(new Error())
            ->addError(new Error());

        $errors = $errorDocument->getErrors();

        $this->assertEquals([new Error(), new Error()], $errors);
    }

    public function testGetStatusCodeWithOneErrorInDocument(): void
    {
        $errorDocument = $this->createErrorDocument()
            ->addError(Error::create()->setStatus("404"));

        $statusCode = $errorDocument->getStatusCode();

        $this->assertEquals("404", $statusCode);
    }

    public function testGetStatusCodeWithErrorInParameter(): void
    {
        $errorDocument = $this->createErrorDocument()
            ->addError(Error::create());

        $statusCode = $errorDocument->getStatusCode(404);

        $this->assertSame(404, $statusCode);
    }

    public function testGetStatusCodeWithMultipleErrorsInDocument(): void
    {
        $errorDocument = $this->createErrorDocument()
            ->addError(Error::create()->setStatus("418"))
            ->addError(Error::create()->setStatus("404"));

        $statusCode = $errorDocument->getStatusCode();

        $this->assertSame(400, $statusCode);
    }

    public function testMissingErrorStatusDefaultsToServerError(): void
    {
        $document = $this->createErrorDocument()->addError(Error::create()->setTitle("Failure"));

        self::assertSame(500, $document->getStatusCode());
    }

    public function testMixedErrorStatusesAreIndependentOfOrder(): void
    {
        $client = Error::create()->setStatus("404");
        $server = Error::create()->setStatus("503");

        self::assertSame(500, $this->createErrorDocument()->addError($client)->addError($server)->getStatusCode());
        self::assertSame(500, $this->createErrorDocument()->addError($server)->addError($client)->getStatusCode());
    }

    private function createErrorDocument(): StubErrorDocument
    {
        return new StubErrorDocument();
    }
}
