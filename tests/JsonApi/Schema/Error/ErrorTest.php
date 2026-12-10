<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Error;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\Error\Error;
use WoohooLabs\Yin\JsonApi\Schema\Error\ErrorSource;
use WoohooLabs\Yin\JsonApi\Schema\Link\ErrorLinks;

class ErrorTest extends TestCase
{
    public function testGetId(): void
    {
        $error = $this->createError()->setId("123456789");

        $id = $error->getId();

        $this->assertSame("123456789", $id);
    }

    public function testGetStatus(): void
    {
        $error = $this->createError()->setStatus("500");

        $status = $error->getStatus();

        $this->assertSame("500", $status);
    }

    public function testGetCode(): void
    {
        $error = $this->createError()->setCode("UNKNOWN_ERROR");

        $code = $error->getCode();

        $this->assertSame("UNKNOWN_ERROR", $code);
    }

    public function testGetLinksWhenNull(): void
    {
        $error = $this->createError();

        $links = $error->getLinks();

        $this->assertNull($links);
    }

    public function testGetLinks(): void
    {
        $links = new ErrorLinks();

        $error = $this->createError()->setLinks($links);

        $this->assertEquals($links, $error->getLinks());
    }

    public function testGetTitle(): void
    {
        $error = $this->createError()->setTitle("Unknown error!");

        $title = $error->getTitle();

        $this->assertSame("Unknown error!", $title);
    }

    public function testGetDetail(): void
    {
        $error = $this->createError()->setDetail("An unknown error has happened and no solution exists.");

        $detail = $error->getDetail();

        $this->assertSame("An unknown error has happened and no solution exists.", $detail);
    }

    public function testGetSource(): void
    {
        $source = new ErrorSource("/data/attributes/name", "name");

        $error = $this->createError()->setSource($source);

        $this->assertEquals($source, $error->getSource());
    }

    public function testGetSourceWhenEmpty(): void
    {
        $error = $this->createError();

        $source = $error->getSource();

        $this->assertNull($source);
    }

    public function testTransformWithEmptyFields(): void
    {
        $id = "123456789";
        $status = "500";
        $code = "UNKNOWN_ERROR";
        $title = "Unknown error!";
        $detail = "An unknown error has happened and no solution exists.";

        $error = $this->createError()
            ->setId($id)
            ->setStatus($status)
            ->setCode($code)
            ->setTitle($title)
            ->setDetail($detail);

        $this->assertEquals(
            [
                "id" => $id,
                "status" => $status,
                "code" => $code,
                "title" => $title,
                "detail" => $detail,
            ],
            $error->transform()
        );
    }

    public function testTransform(): void
    {
        $error = $this->createError()
            ->setId("123456789")
            ->setMeta(["abc" => "def"])
            ->setLinks(new ErrorLinks())
            ->setStatus("500")
            ->setCode("UNKNOWN_ERROR")
            ->setTitle("Unknown error!")
            ->setDetail("An unknown error has happened and no solution exists.")
            ->setSource(new ErrorSource("", ""));

        $this->assertEquals(
            [
                "id" => "123456789",
                "meta" => ["abc" => "def"],
                "links" => [],
                "status" => "500",
                "code" => "UNKNOWN_ERROR",
                "title" => "Unknown error!",
                "detail" => "An unknown error has happened and no solution exists.",
                "source" => [],
            ],
            $error->transform()
        );
    }

    private function createError(): Error
    {
        return new Error();
    }
}
