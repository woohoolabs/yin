<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Serializer;

use Psr\Http\Message\ResponseInterface;

interface SerializerInterface
{
    /**
     * @param array<string, mixed> $content
     */
    public function serialize(ResponseInterface $response, array $content): ResponseInterface;

    public function getBodyAsString(ResponseInterface $response): string;
}
