<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi;

use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Exception\InclusionUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\SortingUnsupported;
use WoohooLabs\Yin\JsonApi\Hydrator\HydratorInterface;
use WoohooLabs\Yin\JsonApi\Hydrator\UpdateRelationshipHydratorInterface;
use WoohooLabs\Yin\JsonApi\JsonApi;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

class JsonApiTest extends TestCase
{
    public function testGetRequest(): void
    {
        $request = $this->createRequest();
        $request = $request->withMethod("PUT");

        $jsonApi = $this->createJsonApi($request);

        $this->assertEquals($request, $jsonApi->getRequest());
    }

    public function testSetRequest(): void
    {
        $request = $this->createRequest()
            ->withMethod("PUT");

        $jsonApi = $this->createJsonApi();
        $jsonApi->setRequest($request);

        $this->assertEquals($request, $jsonApi->getRequest());
    }

    public function testGetResponse(): void
    {
        $response = $this->createResponse()
            ->withStatus(404);

        $jsonApi = $this->createJsonApi(null, $response);

        $this->assertEquals($response, $jsonApi->getResponse());
    }

    public function testSetResponse(): void
    {
        $response = $this->createResponse()
            ->withStatus(404);

        $jsonApi = $this->createJsonApi();
        $jsonApi->setResponse($response);

        $this->assertEquals($response, $jsonApi->getResponse());
    }

    public function testGetPaginationFactory(): void
    {
        $this->expectNotToPerformAssertions();

        $jsonApi = $this->createJsonApi();

        $jsonApi->getPaginationFactory();
    }

    public function testGetExceptionFactory(): void
    {
        $exceptionFactory = new DefaultExceptionFactory();

        $jsonApi = $this->createJsonApi(null, null, $exceptionFactory);

        $this->assertEquals($exceptionFactory, $jsonApi->getExceptionFactory());
    }

    public function testSetExceptionFactory(): void
    {
        $exceptionFactory = new DefaultExceptionFactory();

        $jsonApi = $this->createJsonApi();
        $jsonApi->setExceptionFactory($exceptionFactory);

        $this->assertEquals($exceptionFactory, $jsonApi->getExceptionFactory());
    }

    public function testRespondUsesConfiguredResponse(): void
    {
        $response = $this->createResponse()->withHeader("X-Request-Id", "abc");
        $jsonApi = $this->createJsonApi(null, $response);
        $accepted = $jsonApi->respond()->accepted();

        self::assertSame(202, $accepted->getStatusCode());
        self::assertSame("abc", $accepted->getHeaderLine("X-Request-Id"));
        self::assertSame(200, $response->getStatusCode());
    }

    public function testHydrateForwardsRequestFactoryAndObject(): void
    {
        $jsonApi = $this->createJsonApi();
        $hydrator = $this->createMock(HydratorInterface::class);
        $hydrator->expects(self::once())
            ->method("hydrate")
            ->with($jsonApi->getRequest(), $jsonApi->getExceptionFactory(), ["id" => "1"])
            ->willReturn(["id" => "2"]);

        self::assertSame(["id" => "2"], $jsonApi->hydrate($hydrator, ["id" => "1"]));
    }

    public function testHydrateRelationshipForwardsNameRequestFactoryAndObject(): void
    {
        $jsonApi = $this->createJsonApi();
        $hydrator = $this->createMock(UpdateRelationshipHydratorInterface::class);
        $hydrator->expects(self::once())
            ->method("hydrateRelationship")
            ->with("author", $jsonApi->getRequest(), $jsonApi->getExceptionFactory(), ["id" => "1"])
            ->willReturn(["author" => "2"]);

        self::assertSame(["author" => "2"], $jsonApi->hydrateRelationship("author", $hydrator, ["id" => "1"]));
    }

    public function testDisableIncludesWhenMissing(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequest();

        $this->createJsonApi($request)->disableIncludes();
    }

    public function testDisableIncludesWhenEmpty(): void
    {
        $request = $this->createRequest()
            ->withQueryParams(["include" => ""]);

        $this->expectException(InclusionUnsupported::class);

        $this->createJsonApi($request)->disableIncludes();
    }

    public function testDisableIncludesWhenSet(): void
    {
        $request = $this->createRequest()
            ->withQueryParams(["include" => "users"]);

        $this->expectException(InclusionUnsupported::class);

        $this->createJsonApi($request)->disableIncludes();
    }

    public function testDisableSortingWhenMissing(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequest();

        $this->createJsonApi($request)->disableSorting();
    }

    public function testDisableSortingWhenEmpty(): void
    {
        $request = $this->createRequest()
            ->withQueryParams(["sort" => ""]);

        $this->expectException(SortingUnsupported::class);

        $this->createJsonApi($request)->disableSorting();
    }

    public function testDisableSortingWhenSet(): void
    {
        $request = $this->createRequest()
            ->withQueryParams(["sort" => "firstname"]);

        $this->expectException(SortingUnsupported::class);

        $this->createJsonApi($request)->disableSorting();
    }

    private function createJsonApi(
        ?JsonApiRequest $request = null,
        ?Response $response = null,
        ?ExceptionFactoryInterface $exceptionFactory = null
    ): JsonApi {
        return new JsonApi(
            $request ?? $this->createRequest(),
            $response ?? new Response(),
            $exceptionFactory ?? new DefaultExceptionFactory()
        );
    }

    private function createRequest(?ServerRequestInterface $request = null): JsonApiRequest
    {
        return new JsonApiRequest(
            $request ?? new ServerRequest(),
            new DefaultExceptionFactory(),
            new JsonDeserializer()
        );
    }

    private function createResponse(): Response
    {
        return new Response();
    }
}
