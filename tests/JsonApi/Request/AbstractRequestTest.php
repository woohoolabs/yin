<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request;

use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;
use Laminas\Diactoros\Uri;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Request\AbstractRequest;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

use const UPLOAD_ERR_OK;

class AbstractRequestTest extends TestCase
{
    public function testGetProtocolVersion(): void
    {
        $protocolVersion = "2";

        $request = $this->createRequest()->withProtocolVersion($protocolVersion);
        $this->assertSame($protocolVersion, $request->getProtocolVersion());
    }

    public function testGetHeaders(): void
    {
        $header1Name = "a";
        $header1Value = "b";
        $header2Name = "c";
        $header2Value = "d";
        $headers = [$header1Name => [$header1Value], $header2Name => [$header2Value]];

        $request = $this->createRequestWithHeader($header1Name, $header1Value)->withHeader($header2Name, $header2Value);
        $this->assertEquals($headers, $request->getHeaders());
    }

    public function testHasHeaderWhenHeaderNotExists(): void
    {
        $request = $this->createRequestWithHeader("a", "b");

        $this->assertFalse($request->hasHeader("c"));
    }

    public function testHasHeaderWhenHeaderExists(): void
    {
        $request = $this->createRequestWithHeader("a", "b");

        $this->assertTrue($request->hasHeader("a"));
    }

    public function testGetHeaderWhenHeaderExists(): void
    {
        $request = $this->createRequestWithHeader("a", "b");

        $this->assertEquals(["b"], $request->getHeader("a"));
    }

    public function testGetHeaderLineWhenHeaderNotExists(): void
    {
        $request = $this->createRequestWithHeaders(["a" => ["b", "c", "d"]]);

        $this->assertSame("", $request->getHeaderLine("b"));
    }

    public function testGetHeaderLineWhenHeaderExists(): void
    {
        $request = $this->createRequestWithHeaders(["a" => ["b", "c", "d"]]);

        $this->assertSame("b,c,d", $request->getHeaderLine("a"));
    }

    public function testWithHeader(): void
    {
        $headers = [];
        $headerName = "a";
        $headerValue = "b";

        $request = $this->createRequestWithHeaders($headers);
        $newRequest = $request->withHeader($headerName, $headerValue);
        $this->assertEquals([], $request->getHeader($headerName));
        $this->assertEquals([$headerValue], $newRequest->getHeader($headerName));
    }

    public function testWithAddedHeader(): void
    {
        $headerName = "a";
        $headerValue = "b";
        $headers = [$headerName => $headerValue];

        $request = $this->createRequestWithHeaders($headers);
        $newRequest = $request->withAddedHeader($headerName, $headerValue);
        $this->assertEquals([$headerValue], $request->getHeader($headerName));
        $this->assertEquals([$headerValue, $headerValue], $newRequest->getHeader($headerName));
    }

    public function testWithoutHeader(): void
    {
        $headerName = "a";
        $headerValue = "b";
        $headers = [$headerName => $headerValue];

        $request = $this->createRequestWithHeaders($headers);
        $newRequest = $request->withoutHeader($headerName);

        $this->assertEquals([$headerValue], $request->getHeader($headerName));
        $this->assertEquals([], $newRequest->getHeader($headerName));
    }

    public function testGetBody(): void
    {
        $body = new Stream("php://input");

        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getBody")
            ->willReturn($body);

        $request = $this->createRequest($serverRequest);

        $this->assertEquals($body, $request->getBody());
    }

    public function testWithBody(): void
    {
        $body = new Stream("php://input");

        $request = $this->createRequest();
        $request = $request->withBody($body);

        $this->assertEquals($body, $request->getBody());
    }

    public function testGetRequestTarget(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getRequestTarget")
            ->willReturn("/abc");

        $request = $this->createRequest($serverRequest);

        $this->assertSame("/abc", $request->getRequestTarget());
    }

    public function testWithRequestTarget(): void
    {
        $request = $this->createRequest();

        $newRequest = $request->withRequestTarget("/abc");

        $this->assertSame("/", $request->getRequestTarget());
        $this->assertSame("/abc", $newRequest->getRequestTarget());
    }

    public function testGetMethod(): void
    {
        $method = "PUT";

        $request = $this->createRequest();
        $newRequest = $request->withMethod($method);
        $this->assertSame("GET", $request->getMethod());
        $this->assertSame($method, $newRequest->getMethod());
    }

    public function testGetUri(): void
    {
        $uri = new Uri();

        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getUri")
            ->willReturn($uri);

        $request = $this->createRequest($serverRequest);

        $this->assertEquals($uri, $request->getUri());
    }

    public function testWithUri(): void
    {
        $request = $this->createRequest();

        $request = $request->withUri(new Uri("https://example.com"));

        $this->assertSame("https://example.com", $request->getUri()->__toString());
    }

    public function testGetServerParams(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getServerParams")
            ->willReturn(["abc" => "def"]);

        $request = $this->createRequest($serverRequest);

        $this->assertEquals(["abc" => "def"], $request->getServerParams());
    }

    public function testGetCookieParams(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getCookieParams")
            ->willReturn(["abc" => "def"]);

        $request = $this->createRequest($serverRequest);

        $this->assertEquals(["abc" => "def"], $request->getCookieParams());
    }

    public function testWithCookieParams(): void
    {
        $request = $this->createRequest();

        $request = $request->withCookieParams(["abc" => "def"]);

        $this->assertEquals(["abc" => "def"], $request->getCookieParams());
    }

    public function testGetUploadedFiles(): void
    {
        $serverRequest = $this->createMock(ServerRequestInterface::class);
        $serverRequest->expects($this->once())
            ->method("getUploadedFiles")
            ->willReturn(["abc"]);

        $request = $this->createRequest($serverRequest);

        $this->assertEquals(["abc"], $request->getUploadedFiles());
    }

    public function testWithUploadedFilesReplacesTheTreeOnlyOnTheClone(): void
    {
        $file = new UploadedFile("php://temp", 0, UPLOAD_ERR_OK, "cover.txt");
        $original = $this->createRequest()->withUploadedFiles(["cover" => $file]);
        $files = ["attachments" => [$file]];

        $updated = $original->withUploadedFiles($files);

        self::assertSame(["cover" => $file], $original->getUploadedFiles());
        self::assertSame($files, $updated->getUploadedFiles());
    }

    public function testGetQueryParams(): void
    {
        $queryParamName = "abc";
        $queryParamValue = "cde";
        $queryParams = [$queryParamName => $queryParamValue];

        $request = $this->createRequest();
        $newRequest = $request->withQueryParams($queryParams);
        $this->assertEquals([], $request->getQueryParams());
        $this->assertEquals($queryParams, $newRequest->getQueryParams());
    }

    public function testGetQueryParamWhenNotFound(): void
    {
        $queryParams = [];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals("xyz", $request->getQueryParam("a_b", "xyz"));
    }

    public function testGetQueryParamWhenNotEmpty(): void
    {
        $queryParamName = "abc";
        $queryParamValue = "cde";
        $queryParams = [$queryParamName => $queryParamValue];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($queryParamValue, $request->getQueryParam($queryParamName));
    }

    public function testWithQueryParam(): void
    {
        $queryParams = [];
        $addedQueryParamName = "abc";
        $addedQueryParamValue = "def";

        $request = $this->createRequestWithQueryParams($queryParams);
        $newRequest = $request->withQueryParam($addedQueryParamName, $addedQueryParamValue);
        $this->assertNull($request->getQueryParam($addedQueryParamName));
        $this->assertEquals($addedQueryParamValue, $newRequest->getQueryParam($addedQueryParamName));
    }

    public function testGetParsedBody(): void
    {
        $parsedBody = (object) [
            "data" => (object) [
                "type" => "cat",
                "id" => "tom",
            ],
        ];

        $request = $this->createRequest();
        $newRequest = $request->withParsedBody($parsedBody);
        $this->assertEquals(null, $request->getParsedBody());
        $this->assertEquals($parsedBody, $newRequest->getParsedBody());
    }

    public function testExplicitlyClearingParsedBodyPreservesOriginalLazyParsing(): void
    {
        $serverRequest = (new ServerRequest())->withBody(new Stream("php://temp", "wb+"));
        $serverRequest->getBody()->write('{"data":{"type":"cat"}}');
        $request = $this->createRequest($serverRequest);

        $cleared = $request->withParsedBody(null);

        self::assertNull($cleared->getParsedBody());
        self::assertEquals((object) ["data" => (object) ["type" => "cat"]], $request->getParsedBody());
    }

    public function testGetAttributes(): void
    {
        $attribute1Key = "a";
        $attribute1Value = true;
        $attribute2Key = "b";
        $attribute2Value = 123456;
        $attributes = [$attribute1Key => $attribute1Value, $attribute2Key => $attribute2Value];

        $request = $this->createRequest();
        $newRequest = $request
            ->withAttribute($attribute1Key, $attribute1Value)
            ->withAttribute($attribute2Key, $attribute2Value);

        $this->assertEquals([], $request->getAttributes());
        $this->assertEquals($attributes, $newRequest->getAttributes());
        $this->assertEquals($attribute1Value, $newRequest->getAttribute($attribute1Key));
    }

    public function testWithoutAttributes(): void
    {
        $request = $this->createRequest();
        $newRequest = $request
            ->withAttribute("abc", "cde")
            ->withoutAttribute("abc");

        $this->assertEquals([], $request->getAttributes());
        $this->assertSame([], $newRequest->getAttributes());
    }

    private function createRequest(?ServerRequestInterface $serverRequest = null): JsonApiRequest
    {
        return new JsonApiRequest(
            $serverRequest ?? new ServerRequest(),
            new DefaultExceptionFactory(),
            new JsonDeserializer()
        );
    }

    /**
     * @param array<non-empty-string, string|list<string>> $headers
     */
    private function createRequestWithHeaders(array $headers): AbstractRequest
    {
        $psrRequest = new ServerRequest([], [], null, null, "php://temp", $headers);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    private function createRequestWithHeader(string $headerName, string $headerValue): AbstractRequest
    {
        $psrRequest = (new ServerRequest())->withHeader($headerName, $headerValue);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function createRequestWithQueryParams(array $queryParams): AbstractRequest
    {
        $psrRequest = new ServerRequest();
        $psrRequest = $psrRequest->withQueryParams($queryParams);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }
}
