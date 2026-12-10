<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Link;

use WoohooLabs\Yin\JsonApi\Schema\MetaTrait;

class LinkObject extends Link
{
    use MetaTrait;

    /**
     * @param array<mixed> $meta
     */
    public function __construct(string $href, array $meta = [])
    {
        parent::__construct($href);
        $this->meta = $meta;
    }

    /**
     * @internal
     * @return array<string, mixed>
     */
    public function transform(string $baseUri): array
    {
        $link = ["href" => parent::transform($baseUri)];

        if (empty($this->meta) === false) {
            $link["meta"] = $this->meta;
        }

        return $link;
    }
}
