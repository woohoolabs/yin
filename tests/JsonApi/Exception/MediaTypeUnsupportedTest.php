<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnsupported;

class MediaTypeUnsupportedTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("415", $errors[0]->getStatus());
    }

    public function testGetMediaTypeName(): void
    {
        $exception = $this->createException("media-type");

        $mediaTypeName = $exception->getMediaTypeName();

        $this->assertSame("media-type", $mediaTypeName);
    }

    private function createException(string $mediaType): MediaTypeUnsupported
    {
        return new MediaTypeUnsupported($mediaType);
    }
}
