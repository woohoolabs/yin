<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;

/**
 * @phpstan-import-type ValidationError from ExceptionFactoryInterface
 */
class RequestBodyInvalidJsonApiTest extends TestCase
{
    public function testGetErrorsWithTwoErrors(): void
    {
        $exception = $this->createException(
            "",
            [
                [
                    "message" => "abc.",
                    "property" => "property1",
                ],
                [
                    "message" => "cde!",
                    "property" => "",
                ],
            ]
        );

        $errors = $exception->getErrorDocument()->getErrors();
        $source = $errors[0]->getSource();

        $this->assertCount(2, $errors);
        $this->assertSame("400", $errors[0]->getStatus());
        $this->assertSame("Abc", $errors[0]->getDetail());
        $this->assertSame("property1", $source !== null ? $source->getPointer() : null);
        $this->assertSame("400", $errors[1]->getStatus());
        $this->assertSame("Cde", $errors[1]->getDetail());
        $this->assertNull($errors[1]->getSource());
    }

    public function testGetErrorDocumentWhenNotIncludeOriginal(): void
    {
        $exception = $this->createException("abc", [], false);

        $meta = $exception->getErrorDocument()->getMeta();

        $this->assertSame([], $meta);
    }

    public function testGetErrorDocumentWhenIncludeOriginal(): void
    {
        $exception = $this->createException("\"abc\"", [], true);

        $meta = $exception->getErrorDocument()->getMeta();

        $this->assertEquals(["original" => "abc"], $meta);
    }

    public function testGetValidationErrors(): void
    {
        $expected = [["message" => "abc"], ["message" => "def"]];
        $exception = $this->createException("", $expected);

        $validationErrors = $exception->getValidationErrors();

        $this->assertSame($expected, $validationErrors);
    }

    /**
     * @param array<ValidationError> $validationErrors
     */
    private function createException(string $body = "", array $validationErrors = [], bool $includeOriginal = false): RequestBodyInvalidJsonApi
    {
        $request = StubJsonApiRequest::create();
        $request->getBody()->write($body);

        return new RequestBodyInvalidJsonApi($request, $validationErrors, $includeOriginal);
    }
}
