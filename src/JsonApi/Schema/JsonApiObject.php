<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema;

class JsonApiObject
{
    use MetaTrait;

    /**
     * @param array<mixed> $meta
     */
    public function __construct(
        private string $version,
        array $meta = []
    ) {
        $this->meta = $meta;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * @internal
     * @return array{version?: string, meta?: array<mixed>}
     */
    public function transform(): array
    {
        $result = [];

        if ($this->version !== "") {
            $result["version"] = $this->version;
        }

        if (empty($this->meta) === false) {
            $result["meta"] = $this->meta;
        }

        return $result;
    }
}
