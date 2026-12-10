<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Serializer;

use Laminas\Diactoros\Response;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Serializer\JsonSerializer;

use function json_encode;

class JsonSerializerTest extends TestCase
{
    public function testSerializeBody(): void
    {
        $serializer = new JsonSerializer();

        $response = $serializer->serialize(
            new Response(),
            [
                "data" => [
                    "type" => "cat",
                    "id" => "tom",
                ],
            ]
        );

        $this->assertEquals(
            json_encode(
                [
                    "data" => [
                        "type" => "cat",
                        "id" => "tom",
                    ],
                ]
            ),
            $response->getBody()->__toString()
        );
    }

    public function testGetBodyAsString(): void
    {
        $response = new Response();
        $response->getBody()->write("abc");

        $serializer = new JsonSerializer();

        $this->assertSame("abc", $serializer->getBodyAsString($response));
    }
}
