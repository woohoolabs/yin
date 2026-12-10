<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Exception;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\MediaTypeUnacceptable;

class MediaTypeUnacceptableTest extends TestCase
{
    public function testGetErrors(): void
    {
        $exception = $this->createException("");

        $errors = $exception->getErrorDocument()->getErrors();

        $this->assertCount(1, $errors);
        $this->assertSame("406", $errors[0]->getStatus());
    }

    public function testGetMediaTypeName(): void
    {
        $exception = $this->createException("media-type");

        $mediaType = $exception->getMediaTypeName();

        $this->assertSame("media-type", $mediaType);
    }

    private function createException(string $mediaType): MediaTypeUnacceptable
    {
        return new MediaTypeUnacceptable($mediaType);
    }
}
