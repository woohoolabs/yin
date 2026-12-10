<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Link;

class ProfileLinkObject extends LinkObject
{
    /**
     * @var string[]
     */
    private array $aliases;

    /**
     * @param array<string, string> $aliases
     * @param array<mixed> $meta
     */
    public function __construct(string $href, array $meta = [], array $aliases = [])
    {
        parent::__construct($href);
        $this->meta = $meta;
        $this->aliases = $aliases;
    }

    /**
     * @return array<string, string>
     */
    public function getAliases(): array
    {
        return $this->aliases;
    }

    public function getAlias(string $keyword): string
    {
        return $this->aliases[$keyword] ?? "";
    }

    public function addAlias(string $keyword, string $alias): ProfileLinkObject
    {
        $this->aliases[$keyword] = $alias;

        return $this;
    }

    /**
     * @internal
     * @return array<string, mixed>
     */
    public function transform(string $baseUri): array
    {
        $link = parent::transform($baseUri);

        foreach ($this->aliases as $keyword => $alias) {
            $link["aliases"][$keyword] = $alias;
        }

        return $link;
    }
}
