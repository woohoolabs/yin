<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use Laminas\Diactoros\Response;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ResponseBodyInvalidJson;

class ResponseBodyInvalidJsonTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException();

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("500", $errors[0]->getStatus());
    }

    public function testGetErrorDocumentWhenNotIncludeOriginal(): void
    {
        $exception = $this->createException("abc", "", false);

        $meta = $exception->getErrorDocument()->getMeta();

        $this->assertSame([], $meta);
    }

    public function testGetErrorDocumentWhenIncludeOriginal(): void
    {
        $exception = $this->createException("abc", "", true);

        $meta = $exception->getErrorDocument()->getMeta();

        $this->assertEquals(["original" => "abc"], $meta);
    }

    public function testGetLintMessage(): void
    {
        $exception = $this->createException("", "abc");

        $lintMessage = $exception->getLintMessage();

        $this->assertSame("abc", $lintMessage);
    }

    private function createException(string $body = "", string $lintMessage = "", bool $includeOriginal = false): ResponseBodyInvalidJson
    {
        $response = new Response();
        $response->getBody()->write($body);

        return new ResponseBodyInvalidJson($response, $lintMessage, $includeOriginal);
    }
}
