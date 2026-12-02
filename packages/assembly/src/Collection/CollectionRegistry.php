<?php

namespace Acidtumbleweed\Phpxe\Assembly\Collection;

/**
 * The collections registered for one request.
 */
final class CollectionRegistry
{
    /** @var array<string, ICollection> */
    private array $collections = [];

    public function Add(string $name, ICollection $collection): void
    {
        $this->collections[$name] = $collection;
    }

    public function Has(string $name): bool
    {
        return isset($this->collections[$name]);
    }

    public function Get(string $name): ?ICollection
    {
        return $this->collections[$name] ?? null;
    }
}
