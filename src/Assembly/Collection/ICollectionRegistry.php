<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

/**
 * Manages the collections active for a given assembly at request.
 */
interface ICollectionRegistry
{
    /**
     * Attempts to register a collection with the given handle to this registry.
     * @param string $handle
     * @param ICollection $collection
     * @return bool
     */
    function AddCollection(string $handle, ICollection $collection): bool;

    /**
     * Checks to see if a collection with the specified name exists.
     * @param string $handle
     * @return bool
     */
    function HasCollection(string $handle): bool;

    /**
     * Attempts to retrieve a collection with the specified name, if it has been registered.
     * @param string $handle
     * @return ICollection|false
     */
    function GetCollection(string $handle): ICollection|false;
}
