<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Data;

/**
 * @phpstan-type ResourceObject array{type: string, id: string, ...<string, mixed>}
 * @internal
 */
interface DataInterface
{
    /**
     * @return ResourceObject|null
     */
    public function getResource(string $type, string $id): ?array;

    public function hasPrimaryResources(): bool;

    public function hasPrimaryResource(string $type, string $id): bool;

    public function hasIncludedResources(): bool;

    public function hasIncludedResource(string $type, string $id): bool;

    /**
     * @param iterable<ResourceObject> $transformedResources
     * @return $this
     */
    public function setPrimaryResources(iterable $transformedResources): static;

    /**
     * @param ResourceObject $transformedResource
     * @return $this
     */
    public function addPrimaryResource(array $transformedResource): static;

    /**
     * @param iterable<ResourceObject> $transformedResources
     * @return $this
     */
    public function setIncludedResources(iterable $transformedResources): static;

    /**
     * @param ResourceObject $transformedResource
     * @return $this
     */
    public function addIncludedResource(array $transformedResource): static;

    /**
     * @return ResourceObject|iterable<ResourceObject>|null
     */
    public function transformPrimaryData(): ?iterable;

    /**
     * @return iterable<ResourceObject>
     */
    public function transformIncluded(): iterable;
}
