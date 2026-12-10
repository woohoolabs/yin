<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\TransformerTrait;

class TransformerTraitTest extends TestCase
{
    public function testTransformToDecimal(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(0, $transformerTrait->toDecimal("abc"));
        $this->assertEquals(1.1, $transformerTrait->toDecimal("1.1", 1));
        $this->assertEquals(999.31, $transformerTrait->toDecimal("999.313", 2));
        $this->assertEquals(999.35, $transformerTrait->toDecimal("999.35321", 2));
        $this->assertEquals(999.36, $transformerTrait->toDecimal("999.35621", 2));
    }

    public function testTransformToIso8601Date(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-06-30",
            $transformerTrait->toIso8601Date($this->createDateTime("2015-06-30 16:00:00"))
        );
    }

    public function testTransformToIso8601DateWithTimeZone(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-07-01",
            $transformerTrait->toIso8601Date(
                $this->createDateTime("2015-06-30 23:00:00"),
                new DateTimeZone("Europe/Budapest")
            )
        );
    }

    public function testTransformToIso8601Time(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-06-30T16:00:00+00:00",
            $transformerTrait->toIso8601DateTime($this->createDateTime("2015-06-30 16:00:00"))
        );
    }

    public function testTransformToIso8601TimeWithTimeZone(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-06-30T18:00:00+02:00",
            $transformerTrait->toIso8601DateTime(
                $this->createDateTime("2015-06-30 16:00:00"),
                new DateTimeZone("Europe/Budapest")
            )
        );
    }

    public function testTransformFromSqlToIso8601Time(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-06-30T16:00:00+02:00",
            $transformerTrait->fromSqlToIso8601Time("2015-06-30 16:00:00", new DateTimeZone("Europe/Budapest"))
        );
    }

    public function testTransformFromSqlToUtcIso8601Time(): void
    {
        $transformerTrait = $this->createTransformerTrait();

        $this->assertEquals(
            "2015-06-30T16:00:00+00:00",
            $transformerTrait->fromSqlToUtcIso8601Time("2015-06-30 16:00:00")
        );
    }

    /**
     * @return mixed
     */
    private function createTransformerTrait()
    {
        return new class {
            use TransformerTrait;
        };
    }

    private function createDateTime(string $string, string $timeZone = "UTC"): DateTimeImmutable
    {
        return new DateTimeImmutable($string, new DateTimeZone($timeZone));
    }
}
