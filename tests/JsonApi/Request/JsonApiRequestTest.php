<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Request;

use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\StreamFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamMalformed;
use WoohooLabs\Yin\JsonApi\Exception\QueryParamUnrecognized;
use WoohooLabs\Yin\JsonApi\Exception\RelationshipNotExists;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJson;
use WoohooLabs\Yin\JsonApi\Exception\RequestBodyInvalidJsonApi;
use WoohooLabs\Yin\JsonApi\Exception\RequiredTopLevelMembersMissing;
use WoohooLabs\Yin\JsonApi\Exception\TopLevelMemberNotAllowed;
use WoohooLabs\Yin\JsonApi\Exception\TopLevelMembersIncompatible;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequest;
use WoohooLabs\Yin\JsonApi\Serializer\JsonDeserializer;

use function implode;
use function json_encode;

use const JSON_THROW_ON_ERROR;

class JsonApiRequestTest extends TestCase
{
    public function testValidateJsonApiContentTypeHeader(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "application/vnd.api+json");

        $request->validateContentTypeHeader();
    }

    public function testValidateJsonApiContentTypeHeaderWithSemicolon(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "application/vnd.api+json;");

        $request->validateContentTypeHeader();
    }

    public function testValidateEmptyContentTypeHeader(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "");

        $request->validateContentTypeHeader();
    }

    public function testValidateHtmlContentTypeHeader(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "text/html; charset=utf-8");

        $request->validateContentTypeHeader();
    }

    public function testValidateMultipleMediaTypeContentTypeHeader(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "application/vnd.api+json, text/*;q=0.3, text/html;q=0.7");

        $request->validateContentTypeHeader();
    }

    public function testValidateCaseInsensitiveContentTypeHeader(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("content-type", "Application/vnd.Api+JSON, text/*;q=0.3, text/html;Q=0.7");

        $request->validateContentTypeHeader();
    }

    public function testValidateInvalidContentTypeHeaderWithExtMediaType(): void
    {
        $request = $this->createRequestWithHeader("content-type", 'application/vnd.api+json; ext="ext1,ext2"');

        $this->expectException(MediaTypeUnsupported::class);

        $request->validateContentTypeHeader();
    }

    public function testValidateInvalidContentTypeHeaderWithWhitespaceBeforeParameter(): void
    {
        $request = $this->createRequestWithHeader("content-type", 'application/vnd.api+json ; ext="ext1,ext2"');

        $this->expectException(MediaTypeUnsupported::class);

        $request->validateContentTypeHeader();
    }

    public function testValidateContentTypeHeaderWithJsonApiProfileMediaTypeParameter(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader(
            "content-type",
            "application/vnd.api+json;profile=https://example.com/profiles/last-modified"
        );

        $request->validateContentTypeHeader();
    }

    public function testValidateContentTypeHeaderWithInvalidMediaTypeParameter(): void
    {
        $request = $this->createRequestWithHeader("content-type", "application/vnd.api+json; Charset=utf-8");

        $this->expectException(MediaTypeUnsupported::class);

        $request->validateContentTypeHeader();
    }

    public function testValidateAcceptHeaderWithJsonApiMediaType(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader("accept", "application/vnd.api+json");

        $request->validateAcceptHeader();
    }

    public function testValidateAcceptHeaderWithJsonApiProfileMediaTypeParameter(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithHeader(
            "content-type",
            "application/vnd.api+json; Profile = https://example.com/profiles/last-modified"
        );

        $request->validateContentTypeHeader();
    }

    public function testValidateAcceptHeaderWithInvalidMediaTypeParameters(): void
    {
        $request = $this->createRequestWithHeader("accept", 'application/vnd.api+json; ext="ext1,ext2"; charset=utf-8; lang=en');

        $this->expectException(MediaTypeUnacceptable::class);

        $request->validateAcceptHeader();
    }

    public function testNumericQueryParameterName(): void
    {
        $request = $this->createRequest()->withQueryParams([123 => "a"]);

        $request->validateQueryParams();

        self::assertSame("a", $request->getQueryParam("123"));
    }

    public function testAcceptSelectsHighestQualitySupportedJsonApiAlternative(): void
    {
        $request = $this->createRequestWithHeader(
            "accept",
            'application/vnd.api+json;profile="https://example.org/a,b;c";q=0.9, ' .
            'application/vnd.api+json;profile="https://example.org/other";q=0.2, ' .
            'application/vnd.api+json;ext="https://example.org/unknown"'
        );

        $request->validateAcceptHeader();
        self::assertSame(["https://example.org/a,b;c"], $request->getRequestedProfiles());
    }

    public function testQuotedPairsInProfileParametersAreUnescaped(): void
    {
        $request = $this->createRequestWithHeader("accept", 'application/vnd.api+json;;profile="https://example.org/a\,b\;c"');

        self::assertSame(["https://example.org/a,b;c"], $request->getRequestedProfiles());
    }

    public function testUnsupportedParameterFollowingAProfileRejectsContentType(): void
    {
        $request = $this->createRequestWithHeader("content-type", 'application/vnd.api+json;profile="https://example.org/p";charset=utf-8');
        $this->expectException(MediaTypeUnsupported::class);
        $request->validateContentTypeHeader();
    }

    public function testZeroQualityIsNotAnAcceptableJsonApiAlternative(): void
    {
        $request = $this->createRequestWithHeader("accept", 'application/vnd.api+json;q=0, application/vnd.api+json;ext="https://example.org/x"');
        $this->expectException(MediaTypeUnacceptable::class);
        $request->validateAcceptHeader();
    }

    public function testValidateEmptyQueryParams(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithQueryParams([]);

        $request->validateQueryParams();
    }

    public function testValidateBasicQueryParams(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithQueryParams(
            [
                "fields" => ["user" => "name, address"],
                "include" => ["contacts"],
                "sort" => ["-name"],
                "page" => ["number" => "1"],
                "filter" => ["age" => "21"],
                "profile" => "",
            ]
        );

        $request->validateQueryParams();
    }

    public function testValidateInvalidQueryParams(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => ["user" => "name, address"],
                "paginate" => ["-name"],
            ]
        );

        $this->expectException(QueryParamUnrecognized::class);

        $request->validateQueryParams();
    }

    public function testValidateTopLevelMembersWithoutBody(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequest();

        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenEmpty(): void
    {
        $this->expectException(RequiredTopLevelMembersMissing::class);
        $this->createRequestWithJsonBody([])->validateTopLevelMembers();
    }

    public function testDocumentWithOnlyLinksReportsMissingRequiredMembers(): void
    {
        $request = $this->createRequestWithJsonBody(["links" => ["self" => "/cats"]]);

        try {
            $request->validateTopLevelMembers();
            self::fail("A links-only document must fail validation.");
        } catch (RequiredTopLevelMembersMissing $exception) {
            $document = $exception->getErrorDocument();
            self::assertSame(400, $document->getStatusCode(null));
            self::assertSame("REQUIRED_TOP_LEVEL_MEMBERS_MISSING", $document->getErrors()[0]->getCode());
        }
    }

    public function testNullPrimaryDataIsPresent(): void
    {
        $request = $this->createRequestWithJsonBody(["data" => null, "included" => []]);

        $request->validateTopLevelMembers();

        self::assertEquals((object) ["data" => null, "included" => []], $request->getParsedBody());
    }

    /** @return array<string, array{string, string}> */
    public static function invalidTopLevelValues(): array
    {
        return [
            "scalar data" => ['{"data":false}', "/data"],
            "list meta" => ['{"meta":[]}', "/meta"],
            "object errors" => ['{"errors":{}}', "/errors"],
            "object included" => ['{"data":[],"included":{}}', "/included"],
            "null meta" => ['{"meta":null}', "/meta"],
            "null errors" => ['{"errors":null}', "/errors"],
            "null meta alongside data" => ['{"data":null,"meta":null}', "/meta"],
            "null errors alongside meta" => ['{"meta":{},"errors":null}', "/errors"],
            "scalar meta" => ['{"meta":false}', "/meta"],
            "scalar errors" => ['{"errors":0}', "/errors"],
            "named errors" => ['{"errors":{"problem":{"status":"400"}}}', "/errors"],
        ];
    }

    #[DataProvider("invalidTopLevelValues")]
    public function testInvalidTopLevelValueIdentifiesTheMember(string $json, string $pointer): void
    {
        $request = new JsonApiRequest(
            (new ServerRequest())->withBody((new StreamFactory())->createStream($json)),
            new DefaultExceptionFactory()
        );

        try {
            $request->validateTopLevelMembers();
            self::fail("Expected the invalid top-level value to be rejected.");
        } catch (RequestBodyInvalidJsonApi $exception) {
            $error = $exception->getErrorDocument()->getErrors()[0];
            self::assertSame("400", $error->getStatus());
            self::assertSame($pointer, $error->getSource()?->getPointer());
        }
    }

    public function testEmptyMetaObjectAndEmptyErrorsArrayAreValid(): void
    {
        $this->expectNotToPerformAssertions();
        $request = new JsonApiRequest(
            (new ServerRequest())->withBody((new StreamFactory())->createStream('{"meta":{},"errors":[]}')),
            new DefaultExceptionFactory()
        );

        $request->validateTopLevelMembers();
    }

    public function testNullPrimaryDataCannotCoexistWithErrors(): void
    {
        $request = $this->createRequestWithJsonBody(["data" => null, "errors" => []]);

        $this->expectException(TopLevelMembersIncompatible::class);
        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenDataAndErrors(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [],
                "errors" => [],
            ]
        );

        $this->expectException(TopLevelMembersIncompatible::class);

        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenIncludedWithoutData(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "errors" => [],
                "included" => [],
            ]
        );

        $this->expectException(TopLevelMemberNotAllowed::class);

        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenData(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithJsonBody(
            [
                "data" => [],
            ]
        );

        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenDataAndIncluded(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithJsonBody(
            [
                "data" => [],
                "included" => [],
            ]
        );

        $request->validateTopLevelMembers();
    }

    public function testValidateTopLevelMembersWhenErrors(): void
    {
        $this->expectNotToPerformAssertions();

        $request = $this->createRequestWithJsonBody(
            [
                "errors" => [],
            ]
        );

        $request->validateTopLevelMembers();
    }

    public function testGetIncludedFieldsWhenEmpty(): void
    {
        $request = $this->createRequestWithQueryParams([]);

        $includedFields = $request->getIncludedFields("");

        $this->assertEquals([], $includedFields);
    }

    public function testGetIncludedFieldsForResource(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => [
                    "book" => "title,pages",
                ],
            ]
        );

        $includedFields = $request->getIncludedFields("book");

        $this->assertEquals(["title", "pages"], $includedFields);
    }

    public function testGetIncludedFieldsForUnspecifiedResource(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => [
                    "book" => "title,pages",
                ],
            ]
        );

        $includedFields = $request->getIncludedFields("newspaper");

        $this->assertEquals([], $includedFields);
    }

    public function testGetIncludedFieldWhenMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => "",
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getIncludedFields("");
    }

    public function testGetIncludedFieldWhenFieldMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => [
                    "book" => [],
                ],
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getIncludedFields("");
    }

    public function testIsIncludedFieldWhenAllFieldsRequested(): void
    {
        $request = $this->createRequestWithQueryParams(["fields" => []]);
        $this->assertTrue($request->isIncludedField("book", "title"));

        $request = $this->createRequestWithQueryParams([]);
        $this->assertTrue($request->isIncludedField("book", "title"));
    }

    public function testIsIncludedFieldWhenNoFieldRequested(): void
    {
        $request = $this->createRequestWithQueryParams(["fields" => ["book1" => ""]]);

        $isIncludedField = $request->isIncludedField("book1", "title");

        $this->assertFalse($isIncludedField);
    }

    public function testIsIncludedFieldWhenGivenFieldIsSpecified(): void
    {
        $request = $this->createRequestWithQueryParams(["fields" => ["book" => "title,pages"]]);

        $isIncludedField = $request->isIncludedField("book", "title");

        $this->assertTrue($isIncludedField);
    }

    public function testHasIncludedRelationshipsWhenTrue(): void
    {
        $request = $this->createRequestWithQueryParams(["include" => "authors"]);

        $hasIncludedRelationships = $request->hasIncludedRelationships();

        $this->assertTrue($hasIncludedRelationships);
    }

    public function testHasIncludedRelationshipsWhenFalse(): void
    {
        $queryParams = ["include" => ""];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse($request->hasIncludedRelationships());

        $queryParams = [];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse($request->hasIncludedRelationships());
    }

    public function testGetIncludedEmptyRelationshipsWhenEmpty(): void
    {
        $baseRelationshipPath = "book";
        $includedRelationships = [];
        $queryParams = ["include" => ""];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($includedRelationships, $request->getIncludedRelationships($baseRelationshipPath));

        $queryParams = [];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($includedRelationships, $request->getIncludedRelationships($baseRelationshipPath));
    }

    public function testGetIncludedRelationshipsForPrimaryResource(): void
    {
        $baseRelationshipPath = "";
        $includedRelationships = ["authors"];
        $queryParams = ["include" => implode(",", $includedRelationships)];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($includedRelationships, $request->getIncludedRelationships($baseRelationshipPath));
    }

    public function testGetIncludedRelationshipsForEmbeddedResource(): void
    {
        $baseRelationshipPath = "book";
        $includedRelationships = ["authors"];
        $queryParams = ["include" => "book,book.authors"];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($includedRelationships, $request->getIncludedRelationships($baseRelationshipPath));
    }

    public function testGetIncludedRelationshipsForMultipleEmbeddedResource(): void
    {
        $baseRelationshipPath = "book.authors";
        $includedRelationships = ["contacts", "address"];
        $queryParams = ["include" => "book,book.authors,book.authors.contacts,book.authors.address"];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($includedRelationships, $request->getIncludedRelationships($baseRelationshipPath));
    }

    public function testGetIncludedRelationshipsWhenMalformed(): void
    {
        $this->expectException(QueryParamMalformed::class);

        $queryParams = ["include" => []];

        $request = $this->createRequestWithQueryParams($queryParams);
        $request->getIncludedRelationships("");
    }

    public function testIsIncludedRelationshipForPrimaryResourceWhenEmpty(): void
    {
        $baseRelationshipPath = "";
        $requiredRelationship = "authors";
        $defaultRelationships = [];
        $queryParams = ["include" => ""];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse(
            $request->isIncludedRelationship($baseRelationshipPath, $requiredRelationship, $defaultRelationships)
        );
    }

    public function testIsIncludedRelationshipForPrimaryResourceWhenEmptyWithDefault(): void
    {
        $baseRelationshipPath = "";
        $requiredRelationship = "authors";
        $defaultRelationships = ["publisher" => true];
        $queryParams = [];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse(
            $request->isIncludedRelationship($baseRelationshipPath, $requiredRelationship, $defaultRelationships)
        );
    }

    public function testIsIncludedRelationshipForPrimaryResourceWithDefault(): void
    {
        $baseRelationshipPath = "";
        $requiredRelationship = "authors";
        $defaultRelationships = ["publisher" => true];
        $queryParams = ["include" => "editors"];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse(
            $request->isIncludedRelationship($baseRelationshipPath, $requiredRelationship, $defaultRelationships)
        );
    }

    public function testIsIncludedRelationshipForEmbeddedResource(): void
    {
        $baseRelationshipPath = "authors";
        $requiredRelationship = "contacts";
        $defaultRelationships = [];
        $queryParams = ["include" => "authors,authors.contacts"];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertTrue(
            $request->isIncludedRelationship($baseRelationshipPath, $requiredRelationship, $defaultRelationships)
        );
    }

    public function testIsIncludedRelationshipForEmbeddedResourceWhenDefaulted(): void
    {
        $baseRelationshipPath = "authors";
        $requiredRelationship = "contacts";
        $defaultRelationships = ["contacts" => true];
        $queryParams = ["include" => ""];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertFalse(
            $request->isIncludedRelationship($baseRelationshipPath, $requiredRelationship, $defaultRelationships)
        );
    }

    public function testGetSortingWhenEmpty(): void
    {
        $sorting = [];
        $queryParams = ["sort" => ""];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($sorting, $request->getSorting());
    }

    public function testGetSortingWhenNotEmpty(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "sort" => "name,age,sex",
            ]
        );

        $sorting = $request->getSorting();

        $this->assertEquals(["name", "age", "sex"], $sorting);
    }

    public function testGetSortingWhenMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "sort" => ["name" => "asc"],
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getSorting();
    }

    public function testGetPaginationWhenEmpty(): void
    {
        $pagination = [];
        $queryParams = ["page" => []];

        $request = $this->createRequestWithQueryParams($queryParams);
        $this->assertEquals($pagination, $request->getPagination());
    }

    public function testGetPaginationWhenNotEmpty(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "page" => ["number" => "1", "size" => "10"],
            ]
        );

        $pagination = $request->getPagination();

        $this->assertEquals(["number" => "1", "size" => "10"], $pagination);
    }

    public function testGetPaginationWhenMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "page" => "",
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getPagination();
    }

    public function testGetFilteringWhenEmpty(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "filter" => [],
            ]
        );

        $filtering = $request->getFiltering();

        $this->assertSame([], $filtering);
    }

    public function testGetFilteringWhenNotEmpty(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "filter" => ["name" => "John"],
            ]
        );

        $filtering = $request->getFiltering();

        $this->assertEquals(["name" => "John"], $filtering);
    }

    public function testGetFilteringWhenMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "filter" => "",
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getFiltering();
    }

    public function testGetFilteringParam(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "filter" => ["name" => "John"],
            ]
        );

        $filteringParam = $request->getFilteringParam("name");

        $this->assertEquals("John", $filteringParam);
    }

    public function testGetDefaultFilteringParamWhenNotFound(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "filter" => ["name" => "John"],
            ]
        );

        $filteringParam = $request->getFilteringParam("age", false);

        $this->assertFalse($filteringParam);
    }

    public function testReplacingQueryParamsInvalidatesRemovedProfilesOnTheClone(): void
    {
        $request = $this->createRequestWithQueryParams(["profile" => "https://example.com/p"]);
        $this->assertSame(["https://example.com/p"], $request->getRequiredProfiles());

        $replacement = $request->withQueryParams([0 => "value"]);

        $this->assertSame([0 => "value"], $replacement->getQueryParams());
        $this->assertSame([], $replacement->getRequiredProfiles());
        $this->assertSame(["https://example.com/p"], $request->getRequiredProfiles());
    }

    public function testProfileListsPreserveTheParsedTokensAsStrings(): void
    {
        $profiles = "https://example.com/profiles/42 42 007 42";
        $expected = ["https://example.com/profiles/42", "42", "007"];
        $mediaType = 'application/vnd.api+json;profile="' . $profiles . '"';
        $request = $this->createRequestWithQueryParams(["profile" => $profiles])
            ->withHeader("Accept", $mediaType)
            ->withHeader("Content-Type", $mediaType);

        $this->assertSame($expected, $request->getRequestedProfiles());
        $this->assertSame($expected, $request->getAppliedProfiles());
        $this->assertSame($expected, $request->getRequiredProfiles());
        $this->assertTrue($request->isProfileRequested("42"));
        $this->assertTrue($request->isProfileApplied("007"));
        $this->assertFalse($request->isProfileRequired("7"));
    }

    public function testGetAppliedProfilesWhenEmpty(): void
    {
        $request = $this->createRequestWithHeader("content-type", "application/vnd.api+json");

        $profiles = $request->getAppliedProfiles();

        $this->assertSame([], $profiles);
    }

    public function testGetAppliedProfilesWhenOneProfile(): void
    {
        $request = $this->createRequestWithHeader(
            "content-type",
            "application/vnd.api+json;profile=https://example.com/profiles/last-modified"
        );

        $profiles = $request->getAppliedProfiles();

        $this->assertEquals(
            [
                "https://example.com/profiles/last-modified",
            ],
            $profiles
        );
    }

    public function testGetAppliedProfilesWhenTwoProfiles(): void
    {
        $request = $this->createRequestWithHeader(
            "content-type",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $profiles = $request->getAppliedProfiles();

        $this->assertEquals(
            [
                "https://example.com/profiles/last-modified",
                "https://example.com/profiles/created",
            ],
            $profiles
        );
    }

    public function testGetAppliedProfilesWhenMultipleJsonApiContentTypes(): void
    {
        $request = $this->createRequestWithHeader(
            "content-type",
            'application/vnd.api+json;profile = https://example.com/profiles/last-modified, ' .
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $profiles = $request->getAppliedProfiles();

        $this->assertEquals(
            [
                "https://example.com/profiles/last-modified",
                "https://example.com/profiles/created",
            ],
            $profiles
        );
    }

    public function testIsProfileAppliedWhenTrue(): void
    {
        $request = $this->createRequestWithHeader(
            "content-type",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $isProfileApplied = $request->isProfileApplied("https://example.com/profiles/created");

        $this->assertTrue($isProfileApplied);
    }

    public function testIsProfileAppliedWhenFalse(): void
    {
        $request = $this->createRequestWithHeader(
            "content-type",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $isProfileApplied = $request->isProfileApplied("https://example.com/profiles/inexistent-profile");

        $this->assertFalse($isProfileApplied);
    }

    public function testGetRequestedProfilesWhenEmpty(): void
    {
        $request = $this->createRequestWithHeader("accept", "application/vnd.api+json");

        $profiles = $request->getRequestedProfiles();

        $this->assertSame([], $profiles);
    }

    public function testGetRequestedProfilesWhenTwoProfiles(): void
    {
        $request = $this->createRequestWithHeader(
            "accept",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $profiles = $request->getRequestedProfiles();

        $this->assertEquals(
            [
                "https://example.com/profiles/last-modified",
                "https://example.com/profiles/created",
            ],
            $profiles
        );
    }

    public function testIsProfileRequestedWhenTrue(): void
    {
        $request = $this->createRequestWithHeader(
            "accept",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $isProfileRequested = $request->isProfileRequested("https://example.com/profiles/created");

        $this->assertTrue($isProfileRequested);
    }

    public function testIsProfileRequestedWhenFalse(): void
    {
        $request = $this->createRequestWithHeader(
            "accept",
            'application/vnd.api+json;profile="https://example.com/profiles/last-modified https://example.com/profiles/created"'
        );

        $isProfileRequested = $request->isProfileRequested("https://example.com/profiles/inexistent-profile");

        $this->assertFalse($isProfileRequested);
    }

    public function testGetRequiredProfilesWhenMalformed(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "profile" => [],
            ]
        );

        $this->expectException(QueryParamMalformed::class);

        $request->getRequiredProfiles();
    }

    public function testGetRequiredProfilesWhenEmpty(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "profile" => "",
            ]
        );

        $profiles = $request->getRequiredProfiles();

        $this->assertSame([], $profiles);
    }

    public function testGetRequiredProfilesWhenTwoProfiles(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "profile" => "https://example.com/profiles/last-modified https://example.com/profiles/created",
            ]
        );

        $profiles = $request->getRequiredProfiles();

        $this->assertEquals(
            [
                "https://example.com/profiles/last-modified",
                "https://example.com/profiles/created",
            ],
            $profiles
        );
    }

    public function testIsProfileRequiredWhenTrue(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "profile" => "https://example.com/profiles/last-modified https://example.com/profiles/created",
            ]
        );

        $isProfileRequired = $request->isProfileRequired("https://example.com/profiles/created");

        $this->assertTrue($isProfileRequired);
    }

    public function testIsProfileRequiredWhenFalse(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "profile" => "https://example.com/profiles/last-modified https://example.com/profiles/created",
            ]
        );

        $isProfileRequired = $request->isProfileRequired("https://example.com/profiles/inexistent-profile");

        $this->assertFalse($isProfileRequired);
    }

    public function testWithHeaderInvalidatesParsedJsonApiHeaders(): void
    {
        $request = $this->createRequest()
            ->withHeader(
                "content-type",
                "application/vnd.api+json;profile=https://example.com/profiles/last-modified"
            )
            ->withHeader(
                "accept",
                "application/vnd.api+json;profile=https://example.com/profiles/last-modified"
            );

        $request->getAppliedProfiles();
        $request->getRequestedProfiles();

        $request = $request
            ->withHeader(
                "content-type",
                "application/vnd.api+json;profile=https://example.com/profiles/created"
            )
            ->withHeader(
                "accept",
                "application/vnd.api+json;profile=https://example.com/profiles/created"
            );

        $this->assertEquals(["https://example.com/profiles/created"], $request->getAppliedProfiles());
        $this->assertEquals(["https://example.com/profiles/created"], $request->getRequestedProfiles());
    }

    public function testGetResourceWhenEmpty(): void
    {
        $request = $this->createRequestWithJsonBody([]);

        $resource = $request->getResource();

        $this->assertNull($resource);
    }

    public function testGetResource(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [],
            ]
        );

        $resource = $request->getResource();

        $this->assertEquals([], $resource);
    }

    public function testGetResourceTypeWhenEmpty(): void
    {
        $request = $this->createRequestWithJsonBody([]);

        $type = $request->getResourceType();

        $this->assertNull($type);
    }

    public function testGetResourceType(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "user",
                ],
            ]
        );

        $type = $request->getResourceType();

        $this->assertEquals("user", $type);
    }

    public function testGetResourceIdWhenEmpty(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [],
            ]
        );

        $id = $request->getResourceId();

        $this->assertNull($id);
    }

    public function testGetResourceId(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "id" => "1",
                ],
            ]
        );

        $id = $request->getResourceId();

        $this->assertEquals("1", $id);
    }

    public function testGetResourceAttributes(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "attributes" => [
                        "name" => "Hot dog",
                    ],
                ],
            ]
        );

        $attributes = $request->getResourceAttributes();

        $this->assertEquals(
            (object) ["name" => "Hot dog"],
            $attributes
        );
    }

    public function testGetResourceAttribute(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "attributes" => [
                        "name" => "Hot dog",
                    ],
                ],
            ]
        );

        $name = $request->getResourceAttribute("name");

        $this->assertEquals("Hot dog", $name);
    }

    public function testResourceAttributeDefaultOnlyAppliesToMissingKeys(): void
    {
        $attributes = ["title" => null, "pages" => 0, "published" => false, "subtitle" => "", "notes" => []];
        $request = $this->createRequestWithJsonBody(["data" => ["type" => "books", "attributes" => $attributes]]);

        foreach ($attributes as $name => $value) {
            $this->assertSame($value, $request->getResourceAttribute($name, "fallback"));
        }
        $this->assertSame("fallback", $request->getResourceAttribute("missing", "fallback"));
    }

    public function testEmptyAndOmittedAttributesAllowDefaults(): void
    {
        foreach (['{"data":{"type":"books"}}', '{"data":{"type":"books","attributes":{}}}'] as $json) {
            $request = $this->createRequest()->withBody((new StreamFactory())->createStream($json));
            $this->assertSame("fallback", $request->getResourceAttribute("title", "fallback"));
        }
    }

    public function testMalformedAttributesDoNotUseTheMissingAttributeDefault(): void
    {
        $request = $this->createRequestWithJsonBody(["data" => ["type" => "books", "attributes" => false]]);
        $this->expectException(RequestBodyInvalidJsonApi::class);
        $request->getResourceAttribute("title", "fallback");
    }

    public function testHasToOneRelationshipWhenTrue(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => [
                        "owner" => [
                            "data" => ["type" => "human", "id" => "1"],
                        ],
                    ],
                ],
            ]
        );

        $hasToOneRelationship = $request->hasToOneRelationship("owner");

        $this->assertTrue($hasToOneRelationship);
    }

    public function testHasToOneRelationshipWhenFalse(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => (object) [],
                ],
            ]
        );

        $hasToOneRelationship = $request->hasToOneRelationship("owner");

        $this->assertFalse($hasToOneRelationship);
    }

    public function testGetToOneRelationship(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => [
                        "owner" => [
                            "data" => ["type" => "human", "id" => "1"],
                        ],
                    ],
                ],
            ]
        );

        $resourceIdentifier = $request->getToOneRelationship("owner")->getResourceIdentifier();
        $type = $resourceIdentifier !== null ? $resourceIdentifier->getType() : "";
        $id = $resourceIdentifier !== null ? $resourceIdentifier->getId() : "";

        $this->assertSame("human", $type);
        $this->assertSame("1", $id);
    }

    public function testGetDeletingToOneRelationship(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => [
                        "owner" => [
                            "data" => null,
                        ],
                    ],
                ],
            ]
        );

        $isEmpty = $request->getToOneRelationship("owner")->isEmpty();

        $this->assertTrue($isEmpty);
    }

    public function testGetToOneRelationshiWhenNotExists(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => (object) [],
                ],
            ]
        );

        $this->expectException(RelationshipNotExists::class);

        $request->getToOneRelationship("owner");
    }

    public function testHasToManyRelationshipWhenTrue(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => [
                        "friends" => [
                            "data" => [
                                ["type" => "dog", "id" => "2"],
                                ["type" => "dog", "id" => "3"],
                            ],
                        ],
                    ],
                ],
            ]
        );

        $hasRelationship = $request->hasToManyRelationship("friends");

        $this->assertTrue($hasRelationship);
    }

    public function testHasToManyRelationshipWhenFalse(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => (object) [],
                ],
            ]
        );

        $hasRelationship = $request->hasToManyRelationship("friends");

        $this->assertFalse($hasRelationship);
    }

    public function testGetToManyRelationship(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => [
                        "friends" => [
                            "data" => [
                                ["type" => "dog", "id" => "2"],
                                ["type" => "dog", "id" => "3"],
                            ],
                        ],
                    ],
                ],
            ]
        );

        $resourceIdentifiers = $request->getToManyRelationship("friends")->getResourceIdentifiers();

        $this->assertSame("dog", $resourceIdentifiers[0]->getType());
        $this->assertSame("2", $resourceIdentifiers[0]->getId());
        $this->assertSame("dog", $resourceIdentifiers[1]->getType());
        $this->assertSame("3", $resourceIdentifiers[1]->getId());
    }

    public function testGetToManyRelationshipWhenNotExists(): void
    {
        $request = $this->createRequestWithJsonBody(
            [
                "data" => [
                    "type" => "dog",
                    "id" => "1",
                    "relationships" => (object) [],
                ],
            ]
        );

        $this->expectException(RelationshipNotExists::class);

        $request->getToManyRelationship("friends");
    }

    public function testWithQueryParamsInvalidatesParsedJsonApiQueryParams(): void
    {
        $request = $this->createRequestWithQueryParams(
            [
                "fields" => ["book" => "title,pages"],
                "include" => "authors",
                "page" => ["offset" => 0, "limit" => 10],
                "filter" => ["title" => "Working Effectively with Unit Tests"],
                "sort" => "title",
                "profile" => "https://example.com/profiles/last-modified",
            ]
        );

        $request->getIncludedFields("");
        $request->getIncludedRelationships("");
        $request->getPagination();
        $request->getFiltering();
        $request->getSorting();
        $request->getRequiredProfiles();

        $request = $request->withQueryParams(
            [
                "fields" => ["book" => "isbn"],
                "include" => "publisher",
                "page" => ["number" => 1, "size" => 10],
                "filter" => ["title" => "Building Microservices"],
                "sort" => "isbn",
                "profile" => "https://example.com/profiles/created",
            ]
        );

        $this->assertEquals(["isbn"], $request->getIncludedFields("book"));
        $this->assertEquals(["publisher"], $request->getIncludedRelationships(""));
        $this->assertEquals(["number" => 1, "size" => 10], $request->getPagination());
        $this->assertEquals(["title" => "Building Microservices"], $request->getFiltering());
        $this->assertEquals(["isbn"], $request->getSorting());
        $this->assertEquals(["https://example.com/profiles/created"], $request->getRequiredProfiles());
    }

    public function testAttributeValuesPreserveJsonTypesAtEveryDepth(): void
    {
        $json = '{"data":{"attributes":{"empty":{},"list":[],"indexed":{"0":"a"},"title":null,"rows":[{"child":{}}]}}}';
        $request = $this->createRequest()->withBody((new StreamFactory())->createStream($json));

        self::assertInstanceOf(stdClass::class, $request->getResourceAttributes());
        self::assertInstanceOf(stdClass::class, $request->getResourceAttribute("empty"));
        self::assertSame([], $request->getResourceAttribute("list"));
        self::assertInstanceOf(stdClass::class, $request->getResourceAttribute("indexed"));
        self::assertSame("a", $request->getResourceAttribute("indexed")->{"0"});
        self::assertInstanceOf(stdClass::class, $request->getResourceAttribute("rows")[0]->child);
        self::assertTrue($request->hasResourceAttribute("title"));
        self::assertNull($request->getResourceAttribute("title", "default"));
        self::assertFalse($request->hasResourceAttribute("missing"));
        self::assertSame("default", $request->getResourceAttribute("missing", "default"));
    }

    public function testReplacingTheStreamInvalidatesOnlyTheNewRequestsParsedBody(): void
    {
        $request = $this->createRequest()->withParsedBody((object) ["data" => (object) ["attributes" => new stdClass()]]);
        self::assertInstanceOf(stdClass::class, $request->getResourceAttributes());

        $copy = $request->withBody((new StreamFactory())->createStream('{"data":{}}'));
        self::assertNull($copy->getResourceAttributes());
        self::assertInstanceOf(stdClass::class, $request->getResourceAttributes());
    }

    public function testPreParsedAssociativeBodyCannotBeInterpretedAsAnObject(): void
    {
        $request = $this->createRequest()->withParsedBody(["data" => ["attributes" => []]]);
        $this->expectException(RequestBodyInvalidJsonApi::class);
        $request->getParsedBody();
    }

    public function testInvalidJsonFailsBeforeAccessingAnAttribute(): void
    {
        $request = $this->createRequest()->withBody((new StreamFactory())->createStream('{"data":'));
        $this->expectException(RequestBodyInvalidJson::class);
        $request->getResourceAttribute("title");
    }

    public function testEmptyPostAndStreamRemainEmptyOnRepeatedReads(): void
    {
        $request = new JsonApiRequest((new ServerRequest())->withParsedBody([]), new DefaultExceptionFactory());
        self::assertNull($request->getParsedBody());
        self::assertNull($request->getParsedBody());
    }

    public function testJsonNullIsNotAnAbsentDocument(): void
    {
        $request = $this->createRequest()->withBody((new StreamFactory())->createStream("null"));
        $this->expectException(RequestBodyInvalidJsonApi::class);
        $request->getParsedBody();
    }

    public function testEmptyListIsNotAnEmptyDocumentObject(): void
    {
        $request = $this->createRequest()->withBody((new StreamFactory())->createStream("[]"));
        $this->expectException(RequestBodyInvalidJsonApi::class);
        $request->getParsedBody();
    }

    private function createRequest(): JsonApiRequest
    {
        return new JsonApiRequest(new ServerRequest(), new DefaultExceptionFactory(), new JsonDeserializer());
    }

    /**
     * @param array<string, mixed> $body
     */
    private function createRequestWithJsonBody(array $body): JsonApiRequest
    {
        $stream = (new StreamFactory())->createStream(json_encode((object) $body, JSON_THROW_ON_ERROR));
        $psrRequest = (new ServerRequest())->withBody($stream);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    private function createRequestWithHeader(string $headerName, string $headerValue): JsonApiRequest
    {
        $psrRequest = (new ServerRequest())->withHeader($headerName, $headerValue);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    private function createRequestWithQueryParams(array $queryParams): JsonApiRequest
    {
        $psrRequest = new ServerRequest();
        $psrRequest = $psrRequest->withQueryParams($queryParams);

        return new JsonApiRequest($psrRequest, new DefaultExceptionFactory(), new JsonDeserializer());
    }
}
