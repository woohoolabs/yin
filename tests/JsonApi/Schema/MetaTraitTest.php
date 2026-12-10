<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Schema\MetaTrait;

class MetaTraitTest extends TestCase
{
    public function testGetMeta(): void
    {
        $metaTrait = $this->createMetaTrait()
            ->setMeta(["abc" => "def"]);

        $meta = $metaTrait->getMeta();

        $this->assertEquals(["abc" => "def"], $meta);
    }

    /**
     * @return mixed
     */
    private function createMetaTrait()
    {
        return new class {
            use MetaTrait;
        };
    }
}
