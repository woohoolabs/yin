<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Negotiation;

use Laminas\Diactoros\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\ResponseBodyInvalidJson;
use WoohooLabs\Yin\JsonApi\Exception\ResponseBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Negotiation\ResponseValidator;
use WoohooLabs\Yin\JsonApi\Serializer\JsonSerializer;

class ResponseValidatorTest extends TestCase
{
    public function testValidateJsonBodySuccessfully(): void
    {
        $this->expectNotToPerformAssertions();

        $response = new Response();
        $response->getBody()->write('{"data": {"type":"abc", "id":"cde"}}');
        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());

        $validator->validateJsonBody($response);
    }

    public function testValidateJsonBodyUnsuccessfully(): void
    {
        $response = new Response();
        $response->getBody()->write('{"type');
        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());

        $this->expectException(ResponseBodyInvalidJson::class);

        $validator->validateJsonBody($response);
    }

    public function testValidateJsonApiBodySuccessfully(): void
    {
        $response = new Response();
        $response->getBody()->write(
            <<<EOF
{
  "data": {
    "type": "articles",
    "id": "1",
    "attributes": {
      "title": "JSON API paints my bikeshed!"
    }
  }
}
EOF
        );
        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());

        $validator->validateJsonApiBody($response);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testSchemaAcceptsJsonApi11ResourceMembers(): void
    {
        $response = new Response();
        $response->getBody()->write('{
            "jsonapi":{"version":"1.1","ext":["https://example.org/ext"],"profile":["https://example.org/profile"]},
            "data":{"type":"items","id":"123","lid":"local","attributes":{"display name":"sample","café":true,"links":"text"},
                "relationships":{"owner":{"data":{"type":"people","lid":"local-owner"}}}},
            "links":{"next":null,"describedby":{"href":"/schema","type":"application/schema+json","hreflang":["en"]}}
        }');

        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());
        $validator->validateJsonApiBody($response);
        $this->expectNotToPerformAssertions();
    }

    /** @return array<string, array{string}> */
    public static function invalidDocuments(): array
    {
        return [
            "non-string header" => ['{"errors":[{"source":{"header":42}}]}'],
            "empty error" => ['{"errors":[{}]}'],
            "non-string local identifier" => ['{"data":{"type":"items","id":"1","lid":7}}'],
            "missing linkage identity" => ['{"data":{"type":"items","id":"1","relationships":{"owner":{"data":{"type":"people"}}}}}'],
            "reserved relationship name" => ['{"data":{"type":"items","id":"1","relationships":{"type":{"data":null}}}}'],
            "invalid language hint" => ['{"data":null,"links":{"self":{"href":"/","hreflang":[1]}}}'],
            "non-array profile" => ['{"data":null,"jsonapi":{"profile":"https://example.org/profile"}}'],
        ];
    }

    #[DataProvider("invalidDocuments")]
    public function testSchemaRejectsInvalidDocument(string $document): void
    {
        $response = new Response();
        $response->getBody()->write($document);

        $this->expectException(ResponseBodyInvalidJsonApi::class);
        (new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory()))->validateJsonApiBody($response);
    }

    public function testZeroIsNotAnEmptyJsonApiResponse(): void
    {
        $response = new Response();
        $response->getBody()->write("0");

        $this->expectException(ResponseBodyInvalidJsonApi::class);
        (new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory()))->validateJsonApiBody($response);
    }

    public function testValidateJsonApiSuccessfullyWhenEmptyBody(): void
    {
        $this->expectNotToPerformAssertions();

        $response = new Response();
        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());

        $validator->validateJsonApiBody($response);
    }

    public function testValidateJsonApiBodyUnsuccessfully(): void
    {
        $response = new Response();
        $response->getBody()->write('{"type":"abc", "id":"cde"}');

        $validator = new ResponseValidator(new JsonSerializer(), new DefaultExceptionFactory());

        $this->expectException(ResponseBodyInvalidJsonApi::class);
        $validator->validateJsonApiBody($response);
    }
}
