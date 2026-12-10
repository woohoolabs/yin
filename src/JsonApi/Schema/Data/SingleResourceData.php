<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Data;

use function key;
use function reset;

/**
 * @phpstan-import-type ResourceObject from DataInterface
 * @internal
 */
class SingleResourceData extends AbstractData
{
    /**
     * @return ResourceObject|null
     */
    public function transformPrimaryData(): ?iterable
    {
        if ($this->primaryKeys === []) {
            return null;
        }

        reset($this->primaryKeys);
        $key = key($this->primaryKeys);

        return $this->resources[$key];
    }
}
