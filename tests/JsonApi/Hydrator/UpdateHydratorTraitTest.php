<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Hydrator;

use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Stream;
use LogicException;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DataMemberMissing;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Exception\ResourceIdMissing;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubUpdateHydrator;

use function json_encode;

class UpdateHydratorTraitTest extends TestCase
{
    public function testHydrateWhenBodyEmpty(): void
    {
        $body = [];

        $hydrator = $this->createHydrator();

        $this->expectException(DataMemberMissing::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testHydrateWhenIdMissing(): void
    {
        $body = [
            "data" => [
                "type" => "user",
            ],
        ];

        $hydrator = $this->createHydrator();

        $this->expectException(ResourceIdMissing::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testHydrateId(): void
    {
        $id = "1";
        $body = [
            "data" => [
                "type" => "user",
                "id" => $id,
            ],
        ];

        $hydrator = $this->createHydrator();
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(["id" => $id], $domainObject);
    }

    public function testStringZeroIsAValidResourceId(): void
    {
        $request = $this->createRequest(["data" => ["type" => "user", "id" => "0"]]);
        $result = $this->createHydrator()->hydrateForUpdate($request, new DefaultExceptionFactory(), []);

        $this->assertSame(["id" => "0"], $result);
    }

    public function testNullAttributesAreRejectedBeforeHydration(): void
    {
        $request = $this->createRequest(["data" => ["type" => "user", "id" => "1", "attributes" => null]]);
        $this->expectException(RequestBodyInvalidJsonApi::class);
        $this->createHydrator()->hydrateForUpdate($request, new DefaultExceptionFactory(), []);
    }

    public function testValidateRequest(): void
    {
        $type = "user";
        $id = "1";

        $body = [
            "data" => [
                "type" => $type,
                "id" => $id,
            ],
        ];

        $hydrator = $this->createHydrator(true);

        $this->expectException(LogicException::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function createRequest(array $body): JsonApiRequest
    {
        $data = json_encode($body);
        if ($data === false) {
            $data = "";
        }

        $psrRequest = new ServerRequest();
        $psrRequest = $psrRequest
            ->withParsedBody($body)
            ->withBody(new Stream("php://memory", "rw"));
        $psrRequest->getBody()->write($data);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    private function createHydrator(bool $validationException = false): StubUpdateHydrator
    {
        return new StubUpdateHydrator($validationException);
    }
}
