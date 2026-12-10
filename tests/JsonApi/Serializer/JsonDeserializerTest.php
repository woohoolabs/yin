<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Serializer;

use InvalidArgumentException;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

class JsonDeserializerTest extends TestCase
{
    public function testDeserializeJsonValues(): void
    {
        $deserializer = new JsonDeserializer();
        $streams = new StreamFactory();
        $cases = [
            ['{"key":1}', ["key" => 1]],
            ["[1,2]", [1, 2]],
            ['"abc"', "abc"],
            ["12", 12],
            ["1.5", 1.5],
            ["false", false],
            ["null", null],
        ];

        foreach ($cases as [$json, $expected]) {
            $request = (new ServerRequest())->withBody($streams->createStream($json));
            self::assertSame($expected, $deserializer->deserialize($request));
        }
    }

    public function testDeserializeNullBody(): void
    {
        $request = $this->createRequestWithJsonBody(null);

        $deserializer = new JsonDeserializer();

        $this->assertNull($deserializer->deserialize($request));
    }

    public function testDeserializeEmptyBody(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createRequestWithJsonBody("");
    }

    public function testDeserialize(): void
    {
        $parsedBody = [
            "data" => [
                "type" => "cat",
                "id" => "tom",
            ],
        ];

        $request = $this->createRequestWithJsonBody($parsedBody);

        $this->assertEquals($parsedBody, $request->getParsedBody());
    }

    private function createRequestWithJsonBody(mixed $body): ServerRequest
    {
        $request = new ServerRequest();

        return $request->withParsedBody($body);
    }
}
