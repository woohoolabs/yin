<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema;

trait MetaTrait
{
    /**
     * @var array<mixed>
     */
    protected $meta = [];

    /**
     * @return array<mixed>
     */
    public function getMeta(): array
    {
        return $this->meta;
    }

    /**
     * @param array<mixed> $meta
     * @return $this
     */
    public function setMeta(array $meta)
    {
        $this->meta = $meta;

        return $this;
    }
}
