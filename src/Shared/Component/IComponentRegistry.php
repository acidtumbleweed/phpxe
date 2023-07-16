<?php

namespace Acidtumbleweed\Jetson\Shared\Component;

/**
 * The core interface for any component registry. A component registry
 * maintains a list of components that are needed for an assembly to process.
 * Each component's ID is mapped to its type.
 */
interface IComponentRegistry
{
    /**
     * Checks to see if this registry contains a component with the given name.
     * @param string $name
     * @return bool
     */
    function HasComponent(string $name): bool;

    /**
     * Returns the index for the component of the given name or false if
     * it isn't registered within this registry.
     * @param string $name
     * @return int|false
     */
    function ComponentIndex(string $name): int|false;

    /**
     * Returns the component instance at the given index of false if it
     * can't ve found or there was an error.
     * @param int $index
     * @return IComponent|false
     */
    function ComponentAtIndex(int $index): IComponent|false;

    /**
     * Pushes a new component into the registry. Returns the index for the
     * component of the given name or false if it failed to register or an
     * error occurred.
     * @param IComponentService $componentService
     * @param string $name
     * @return int|false
     */
    function PushComponent(IComponentService $componentService, string $name): int|false;
}
