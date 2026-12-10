<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Negotiation;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamUnrecognized;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJson;
use WoohooLabs\Yin\JsonApi\Negotiation\RequestValidator;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

class RequestValidatorTest extends TestCase
{
    /**
     * Test valid request without Request validation Exceptions
     */
    public function testNegotiateWhenValidRequest(): void
    {
        $request = $this->createMock(JsonApiRequestInterface::class);
        $request->expects($this->once())
            ->method("validateContentTypeHeader");

        $request->expects($this->once())
            ->method("validateAcceptHeader");
        $validator = $this->createRequestValidator();

        $validator->negotiate($request);
    }

    #[DataProvider("getValidContentTypes")]
    public function testNegotiateWhenContentTypeHeaderSupported(string $contentType): void
    {
        $this->expectNotToPerformAssertions();

        // Content-Type and Accept is valid
        $serverRequest = $this->createServerRequest($contentType, "application/vnd.api+json");
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $validator->negotiate($request);
    }

    #[DataProvider("getInvalidContentTypes")]
    public function testNegotiateWhenContentTypeHeaderUnsupported(string $contentType): void
    {
        // Content-Type is invalid, Accept is valid
        $serverRequest = $this->createServerRequest($contentType, "application/vnd.api+json");
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $this->expectException(MediaTypeUnsupported::class);

        $validator->negotiate($request);
    }

    #[DataProvider("getValidContentTypes")]
    public function testNegotiateWhenAcceptHeaderAcceptable(string $accept): void
    {
        $this->expectNotToPerformAssertions();

        // Content-Type is valid, Accept is invalid
        $serverRequest = $this->createServerRequest("application/vnd.api+json", $accept);
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $validator->negotiate($request);
    }

    #[DataProvider("getInvalidContentTypes")]
    public function testNegotiateWhenAcceptHeaderUnacceptable(string $accept): void
    {
        // Content-Type is valid, Accept is invalid
        $serverRequest = $this->createServerRequest("application/vnd.api+json", $accept);
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $this->expectException(MediaTypeUnacceptable::class);

        $validator->negotiate($request);
    }

    public function testValidateQueryParamsWhenValid(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getQueryParams")
            ->willReturn(
                [
                    "fields" => ["foo" => "bar"],
                    "include" => "baz",
                    "sort" => "asc",
                    "page" => "1",
                    "filter" => "search",
                    "profile" => "https://example.com/profiles/last-modified",
                ]
            );

        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $validator->validateQueryParams($request);
    }

    public function testValidateQueryParamsWhenInvalid(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getQueryParams")
            ->willReturn(["foo" => "bar"]);
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $this->expectException(QueryParamUnrecognized::class);
        $this->expectExceptionMessage("Query parameter 'foo' can't be recognized!");

        $validator->validateQueryParams($request);
    }

    #[DataProvider("getEmptyMessages")]
    public function testValidateJsonBodyWhenEmpty(string $message): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $this->setFakeBody($serverRequest, $message);
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $validator->validateJsonBody($request);
    }

    #[DataProvider("getValidJsonMessages")]
    public function testValidateJsonBodyWhenValid(string $message): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $this->setFakeBody($serverRequest, $message);
        $request = $this->createRequest($serverRequest);
        $validator = $this->createRequestValidator();

        $validator->validateJsonBody($request);
    }

    #[DataProvider("getInvalidJsonMessages")]
    public function testValidateJsonBodyWhenInvalid(string $message): void
    {
        $server = $this->createMock(ServerRequestInterface::class);
        $this->setFakeBody($server, $message);
        $request = $this->createRequest($server);
        $validator = $this->createRequestValidator();

        $this->expectException(RequestBodyInvalidJson::class);

        $validator->validateJsonBody($request);
    }

    private function createServerRequest(string $contentType, string $accept): ServerRequestInterface
    {
        return (new ServerRequest())
            ->withHeader("Content-Type", $contentType)
            ->withHeader("Accept", $accept);
    }

    private function createRequest(ServerRequestInterface $serverRequest): JsonApiRequestInterface
    {
        return new JsonApiRequest($serverRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    /**
     * @param ServerRequestInterface&MockObject $request
     */
    private function setFakeBody(ServerRequestInterface $request, string $body): void
    {
        $stream = $this->createMock(StreamInterface::class);

        $stream->expects($this->once())
            ->method("__toString")
            ->willReturn($body);

        $request->expects($this->once())
            ->method("getBody")
            ->willReturn($stream);
    }

    private function createRequestValidator(bool $includeOriginalMessageResponse = true): RequestValidator
    {
        return new RequestValidator(new DefaultExceptionFactory(), $includeOriginalMessageResponse);
    }

    public static function getInvalidContentTypes(): array
    {
        return [
            ["application/vnd.api+json; charset=utf-8"],
            ['application/vnd.api+json; ext="ext1,ext2"'],
        ];
    }

    public static function getValidContentTypes(): array
    {
        return [
            ["application/vnd.api+json"],
            ["application/vnd.api+json;profile=\"https://example.com/profiles/last-modified\""],
            ["application/vnd.api+json;profile=\"https://example.com/profiles/last-modified\", application/vnd.api+json"],
            ["application/vnd.api+json; PROFILE=\"https://example.com/profiles/last-modified\", application/vnd.api+json"],
            ["text/html; charset=utf-8"],
        ];
    }

    public static function getEmptyMessages(): array
    {
        return [
            [""],
        ];
    }

    public static function getValidJsonMessages(): array
    {
        return [
            ["{}"],
            ['{"employees":[
                {"firstName":"John", "lastName":"Doe"},
                {"firstName":"Anna", "lastName":"Smith"},
                {"firstName":"Peter", "lastName":"Jones"}
            ]}',
            ],
        ];
    }

    public static function getInvalidJsonMessages(): array
    {
        return [
            ["{abc"],
            ["{\xEF\xBB\xBF}"],
        ];
    }
}
