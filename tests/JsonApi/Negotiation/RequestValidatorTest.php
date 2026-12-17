<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Negotiation;

use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\JsonApiExceptionInterface;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamUnrecognized;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJson;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdentityExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdMismatch;
use WoohooLabs\Yin\JsonApi\Exception\ResourceTypeMissing;
use WoohooLabs\Yin\JsonApi\Exception\ResourceTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Negotiation\RequestValidator;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

use function json_encode;

use const JSON_THROW_ON_ERROR;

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
        $this->expectExceptionMessage("Query parameter 'foo' can't be recognized");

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

    public function testResourceTypeAcceptsOneOrSeveralTypesWithoutAnId(): void
    {
        $request = $this->createRequest(new ServerRequest())->withParsedBody((object) ["data" => (object) ["type" => "books"]]);
        $validator = $this->createRequestValidator();

        $validator->validateResourceType($request, ["books"]);
        $validator->validateResourceType($request, ["articles", "books"]);

        $this->assertEquals((object) ["type" => "books"], $request->getResource());
    }

    public function testTypeValidationRejectsMissingTypesWithoutRequiringAnId(): void
    {
        $request = $this->createRequest(new ServerRequest())->withParsedBody((object) ["data" => (object) ["attributes" => (object) []]]);
        $this->expectException(ResourceTypeMissing::class);
        $this->createRequestValidator()->validateResourceType($request, ["books"]);
    }

    public function testResourceIdentityUsesTheExactStringIdAndReadsTheResourceOnce(): void
    {
        $request = $this->createMock(JsonApiRequestInterface::class);
        $request->expects($this->once())->method("getResource")->willReturn((object) ["type" => "books", "id" => "0"]);

        $this->createRequestValidator()->validateResourceIdentity($request, ["articles", "books"], "0");
    }

    public function testTypeConflictPreservesTheAcceptedTypes(): void
    {
        $request = $this->createRequest(new ServerRequest())->withParsedBody((object) ["data" => (object) ["type" => "Books"]]);
        try {
            $this->createRequestValidator()->validateResourceType($request, ["articles", "books"]);
            self::fail("Resource types must match exactly.");
        } catch (ResourceTypeUnacceptable $exception) {
            $this->assertSame("Books", $exception->getCurrentType());
            $this->assertSame(["articles", "books"], $exception->getAcceptedTypes());
            $error = $exception->getErrorDocument()->getErrors()[0];
            $this->assertSame("409", $error->getStatus());
            $this->assertSame("/data/type", $error->getSource()?->getPointer());
        }
    }

    /** @param array<string, mixed> $body */
    #[DataProvider("getInvalidResourceIdentities")]
    public function testInvalidResourceIdentity(array $body, string $status, string $code, string $pointer): void
    {
        $request = $this->createRequest(new ServerRequest())->withBody((new StreamFactory())->createStream(json_encode($body, JSON_THROW_ON_ERROR)));
        try {
            $this->createRequestValidator()->validateResourceIdentity($request, ["books"], "1");
            self::fail("The request does not identify the target book.");
        } catch (JsonApiExceptionInterface $exception) {
            $error = $exception->getErrorDocument()->getErrors()[0];
            $this->assertSame($status, $error->getStatus());
            $this->assertSame($code, $error->getCode());
            $this->assertSame($pointer, $error->getSource()?->getPointer());
        }
    }

    /** @return array<string, array{array<string, mixed>, string, string, string}> */
    public static function getInvalidResourceIdentities(): array
    {
        return [
            "no data" => [["meta" => []], "400", "DATA_MEMBER_MISSING", ""],
            "null data" => [["data" => null], "400", "DATA_MEMBER_MISSING", ""],
            "scalar" => [["data" => "books"], "400", "REQUEST_BODY_INVALID_JSON_API", "/data"],
            "collection" => [["data" => [["type" => "books", "id" => "1"]]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data"],
            "missing type" => [["data" => ["id" => "1"]], "400", "RESOURCE_TYPE_MISSING", "/data"],
            "empty type" => [["data" => ["type" => ""]], "400", "RESOURCE_TYPE_MISSING", "/data"],
            "array type" => [["data" => ["type" => ["books"]]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/type"],
            "numeric type" => [["data" => ["type" => 1]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/type"],
            "empty collection" => [["data" => []], "400", "REQUEST_BODY_INVALID_JSON_API", "/data"],
            "empty list attributes" => [["data" => ["type" => "books", "id" => "1", "attributes" => []]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/attributes"],
            "empty list relationships" => [["data" => ["type" => "books", "id" => "1", "relationships" => []]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/relationships"],
            "invalid linkage" => [
                ["data" => ["type" => "books", "id" => "1", "relationships" => ["a/b~c" => ["data" => [[]]]]]],
                "400",
                "REQUEST_BODY_INVALID_JSON_API",
                "/data/relationships/a~1b~0c/data/0",
            ],
            "null attributes" => [["data" => ["type" => "books", "id" => "1", "attributes" => null]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/attributes"],
            "list attributes" => [["data" => ["type" => "books", "id" => "1", "attributes" => ["title"]]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/attributes"],
            "scalar attributes" => [["data" => ["type" => "books", "id" => "1", "attributes" => "title"]], "400", "REQUEST_BODY_INVALID_JSON_API", "/data/attributes"],
            "type conflict" => [["data" => ["type" => "authors", "id" => "1"]], "409", "RESOURCE_TYPE_UNACCEPTABLE", "/data/type"],
            "missing ID" => [["data" => ["type" => "books"]], "400", "RESOURCE_ID_MISSING", "/data"],
            "empty ID" => [["data" => ["type" => "books", "id" => ""]], "400", "RESOURCE_ID_MISSING", "/data"],
            "numeric ID" => [["data" => ["type" => "books", "id" => 1]], "400", "RESOURCE_ID_INVALID", "/data/id"],
            "null ID" => [["data" => ["type" => "books", "id" => null]], "400", "RESOURCE_ID_INVALID", "/data/id"],
            "array ID" => [["data" => ["type" => "books", "id" => []]], "400", "RESOURCE_ID_INVALID", "/data/id"],
            "ID conflict" => [["data" => ["type" => "books", "id" => "01"]], "409", "RESOURCE_ID_MISMATCH", "/data/id"],
        ];
    }

    public function testResourceIdMismatchUsesTheConfiguredFactory(): void
    {
        $request = $this->createRequest(new ServerRequest())->withParsedBody((object) ["data" => (object) ["type" => "books", "id" => "2"]]);
        $factory = $this->createMock(ResourceIdentityExceptionFactoryInterface::class);
        $exception = new ResourceIdMismatch("2", "1");
        $factory->expects($this->once())->method("createResourceIdMismatchException")->with("2", "1")->willReturn($exception);

        try {
            (new RequestValidator($factory))->validateResourceIdentity($request, ["books"], "1");
            self::fail("The resource ID does not match.");
        } catch (ResourceIdMismatch $error) {
            $this->assertSame($exception, $error);
        }
    }

    public function testResourceIdMismatchWithAnExistingExceptionFactory(): void
    {
        $request = $this->createRequest(new ServerRequest())->withParsedBody((object) ["data" => (object) ["type" => "books", "id" => "2"]]);
        $factory = self::createStub(ExceptionFactoryInterface::class);

        try {
            (new RequestValidator($factory))->validateResourceIdentity($request, ["books"], "1");
            self::fail("The resource ID does not match.");
        } catch (ResourceIdMismatch $exception) {
            $this->assertSame("2", $exception->getCurrentId());
            $this->assertSame("1", $exception->getExpectedId());
            $this->assertSame(409, $exception->getCode());
        }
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
