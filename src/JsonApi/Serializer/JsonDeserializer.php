<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Serializer;

use Psr\Http\Message\ServerRequestInterface;
use stdClass;

use function json_decode;

use const JSON_THROW_ON_ERROR;

class JsonDeserializer implements DeserializerInterface
{
    /**
     * @param positive-int $depth
     */
    public function __construct(
        private readonly int $options = 0,
        private readonly int $depth = 512
    ) {
    }

    /** @return stdClass|list<mixed>|string|int|float|bool|null */
    public function deserialize(ServerRequestInterface $request): stdClass|array|string|int|float|bool|null
    {
        $json = (string) $request->getBody();
        return $json === "" ? null : json_decode($json, false, $this->depth, $this->options | JSON_THROW_ON_ERROR);
    }
}
