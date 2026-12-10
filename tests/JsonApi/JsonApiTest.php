<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi;

use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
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

    public function testResponseFactoryIsOnlyCalledWhenBuildingAResponse(): void
    {
        $factory = $this->createMock(ResponseFactoryInterface::class);
        $factory->expects(self::never())->method("createResponse");
        $api = $this->createJsonApi(null, $factory);

        $api->hydrate(self::createStub(HydratorInterface::class), []);
        $api->respond();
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
        ?ResponseFactoryInterface $responseFactory = null,
        ?ExceptionFactoryInterface $exceptionFactory = null
    ): JsonApi {
        return new JsonApi(
            $request ?? $this->createRequest(),
            $responseFactory ?? new ResponseFactory(),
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
}
