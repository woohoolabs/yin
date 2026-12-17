<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Hydrator;

use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\TestCase;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\DataMemberMissing;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\RelationshipTypeInappropriate;
use WoohooLabs\Yin\JsonApi\Exception\ResourceTypeMissing;
use WoohooLabs\Yin\JsonApi\Exception\ResourceTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Hydrator\AbstractHydrator;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToManyRelationship;
use WoohooLabs\Yin\JsonApi\Hydrator\Relationship\ToOneRelationship;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubHydrator;

use function json_encode;

use const JSON_THROW_ON_ERROR;

class AbstractHydratorTest extends TestCase
{
    public function testAttributeHydratorReceivesTheNestedObjectAndTheResourceObject(): void
    {
        $request = $this->createRequest([
            "data" => [
                "type" => "elephant",
                "attributes" => ["details" => ["tags" => [], "metadata" => new stdClass()]],
            ],
        ]);
        $hydrator = $this->createHydrator(["elephant"], [
            "details" => static function (array $elephant, stdClass $details, stdClass $resource): array {
                self::assertSame($details, $resource->attributes->details);
                self::assertInstanceOf(stdClass::class, $details->metadata);
                $elephant["tags"] = $details->tags;
                return $elephant;
            },
        ]);

        self::assertSame(["tags" => []], $hydrator->hydrateForCreate($request, new DefaultExceptionFactory(), []));
    }

    public function testDirectRelationshipUpdatePreservesTheListOfIdentifierObjects(): void
    {
        $request = $this->createRequest(["data" => [["type" => "elephant", "id" => "7"]]]);
        $hydrator = $this->createHydrator(["elephant"], [], [
            "children" => static function (array $elephant, ToManyRelationship $children, array $data): array {
                self::assertInstanceOf(stdClass::class, $data[0]);
                self::assertSame([$data[0]->id], $children->getResourceIdentifierIds());
                $elephant["children"] = $children->getResourceIdentifierIds();
                return $elephant;
            },
        ]);

        $result = $hydrator->hydrateForRelationshipUpdate("children", $request, new DefaultExceptionFactory(), []);
        self::assertSame(["children" => ["7"]], $result);
    }

    public function testOnlyExplicitNullClearsAToOneRelationship(): void
    {
        $hydrator = $this->createHydrator(["elephant"], [], [
            "owner" => static function (array $elephant, ToOneRelationship $owner): array {
                $elephant["owner"] = $owner->getResourceIdentifier();
                return $elephant;
            },
        ]);
        $request = $this->createRequest(["data" => null]);
        $result = $hydrator->hydrateForRelationshipUpdate("owner", $request, new DefaultExceptionFactory(), ["owner" => "7"]);
        self::assertSame(["owner" => null], $result);

        $this->expectException(DataMemberMissing::class);
        $hydrator->hydrateForRelationshipUpdate("owner", $this->createRequest([]), new DefaultExceptionFactory(), ["owner" => "7"]);
    }

    public function testValidateTypeWhenMissing(): void
    {
        $body = [
            "data" => (object) [],
        ];

        $hydrator = $this->createHydrator();

        $this->expectException(ResourceTypeMissing::class);
        $hydrator->hydrateForCreate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testValidateTypeWhenUnacceptableAndOnlyOneAcceptable(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
            ],
        ];

        $hydrator = $this->createHydrator(["fox"]);

        $this->expectException(ResourceTypeUnacceptable::class);
        $hydrator->hydrateForCreate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testValidateTypeWhenUnacceptableAndMoreAcceptable(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
            ],
        ];

        $hydrator = $this->createHydrator(["fox", "wolf"]);

        $this->expectException(ResourceTypeUnacceptable::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testHydrateAttributesWhenEmpty(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
            ],
        ];

        $hydrator = $this->createHydrator(["elephant"]);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals([], $domainObject);
    }

    public function testHydrateAttributesWhenNull(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "attributes" => [
                    "height" => null,
                ],
            ],
        ];
        $attributeHydrator = [
            "height" => function (array &$elephant, ?int $attribute): void {
                $elephant["height"] = $attribute;
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], $attributeHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(['height' => null], $domainObject);
    }

    public function testHydrateAttributesWhenHydratorEmpty(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "attributes" => [
                    "height" => 2.5,
                ],
            ],
        ];
        $attributeHydrator = [
            "weight" => function (array &$elephant, int $attribute): void {
                $elephant["weight"] = $attribute;
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], $attributeHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals([], $domainObject);
    }

    public function testHydrateAttributesWhenHydratorReturnByReference(): void
    {
        $weight = 1000;
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "attributes" => [
                    "weight" => $weight,
                ],
            ],
        ];
        $attributeHydrator = [
            "weight" => function (array &$elephant, int $attribute): void {
                $elephant["weight"] = $attribute;
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], $attributeHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(["weight" => $weight], $domainObject);
    }

    public function testHydrateAttributesWhenHydratorReturnByValue(): void
    {
        $weight = 1000;
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "attributes" => [
                    "weight" => $weight,
                ],
            ],
        ];
        $attributeHydrator = [
            "weight" => function (array $elephant, int $attribute): array {
                $elephant["weight"] = $attribute;
                return $elephant;
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], $attributeHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(["weight" => $weight], $domainObject);
    }

    public function testHydrateRelationshipsWhenHydratorEmpty(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "relationships" => [
                    "parents" => ["data" => []],
                ],
            ],
        ];
        $relationshipHydrator = [
            "children" => function (array &$elephant, ToManyRelationship $children): void {
                $elephant["children"] = ["Dumbo", "Mambo"];
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], [], $relationshipHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals([], $domainObject);
    }

    public function testHydrateRelationshipsWhenCardinalityInappropriate(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "relationships" => [
                    "children" => [
                        "data" => [
                            "type" => "elephant",
                            "id" => "2",
                        ],
                    ],
                ],
            ],
        ];
        $relationshipHydrator = [
            "children" => function (array &$elephant, ToManyRelationship $children): void {
                $elephant["children"] = $children->getResourceIdentifiers();
            },
        ];
        $hydrator = $this->createHydrator(["elephant"], [], $relationshipHydrator);

        $this->expectException(RelationshipTypeInappropriate::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testHydrateRelationshipsWhenCardinalityInappropriate2(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "relationships" => [
                    "children" => [
                        "data" => [
                            [
                                "type" => "elephant",
                                "id" => "2",
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $relationshipHydrator = [
            "children" => function (array &$elephant, ToOneRelationship $children): void {
                $elephant["children"] = $children->getResourceIdentifier();
            },
        ];
        $hydrator = $this->createHydrator(["elephant"], [], $relationshipHydrator);

        $this->expectException(RelationshipTypeInappropriate::class);
        $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
    }

    public function testHydrateRelationshipsWhenExpectedCardinalityIsNotSet(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "relationships" => [
                    "children" => [
                        "data" => [
                            [
                                "type" => "elephant",
                                "id" => "2",
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $relationshipHydrator = [
            "children" => function (array &$elephant, $children): void {
                $elephant["children"] = "Dumbo";
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], [], $relationshipHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(["children" => "Dumbo"], $domainObject);
    }

    public function testHydrateRelationships(): void
    {
        $body = [
            "data" => [
                "type" => "elephant",
                "id" => "1",
                "relationships" => [
                    "owner" => [
                        "data" => [
                            "type" => "person",
                            "id" => "1",
                        ],
                    ],
                    "children" => [
                        "data" => [
                            [
                                "type" => "elephant",
                                "id" => "2",
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $relationshipHydrator = [
            "owner" => function (array $elephant, ToOneRelationship $owner): array {
                $resourceIdentifier = $owner->getResourceIdentifier();

                $elephant["owner"] = $resourceIdentifier !== null ? $resourceIdentifier->getId() : "";
                return $elephant;
            },
            "children" => function (array &$elephant, ToManyRelationship $children): void {
                $elephant["children"] = $children->getResourceIdentifierIds();
            },
        ];

        $hydrator = $this->createHydrator(["elephant"], [], $relationshipHydrator);
        $domainObject = $hydrator->hydrateForUpdate($this->createRequest($body), new DefaultExceptionFactory(), []);
        $this->assertEquals(["owner" => "1", "children" => ["2"]], $domainObject);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function createRequest(array $body): JsonApiRequest
    {
        $stream = (new StreamFactory())->createStream(json_encode((object) $body, JSON_THROW_ON_ERROR));
        $psrRequest = (new ServerRequest())->withBody($stream);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    /**
     * @param list<string> $acceptedTypes
     * @param array<string, callable> $attributeHydrator
     * @param array<string, callable> $relationshipHydrator
     */
    private function createHydrator(
        array $acceptedTypes = [],
        array $attributeHydrator = [],
        array $relationshipHydrator = []
    ): AbstractHydrator {
        return new StubHydrator($acceptedTypes, $attributeHydrator, $relationshipHydrator);
    }
}
