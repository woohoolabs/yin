<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Data;

use function array_values;

/**
 * @phpstan-import-type ResourceObject from DataInterface
 * @internal
 */
class CollectionData extends AbstractData
{
    /**
     * @return list<ResourceObject>
     */
    public function transformPrimaryData(): ?iterable
    {
        return array_values($this->primaryKeys);
    }
}
