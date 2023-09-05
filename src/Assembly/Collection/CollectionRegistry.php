<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

/**
 * The primary collection registry for an assembly
 */
final class CollectionRegistry implements ICollectionRegistry
{
    private array $collections = [];

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        $registry = new CollectionRegistry();
        $registry->collections = $arr['collections'];
        return $registry;
    }

    /**
     * @inheritDoc
     */
    function HasCollection(string $handle): bool
    {
        return array_key_exists($handle, $this->collections);
    }

    /**
     * @inheritDoc
     */
    function GetCollection(string $handle): ICollection|false
    {
        if (!$this->HasCollection($handle))
            return false;

        return $this->collections[$handle];
    }

    /**
     * @inheritDoc
     */
    function AddCollection(string $handle, ICollection $collection): bool
    {
        $this->collections[$handle] = $collection;

        return true;
    }
}
