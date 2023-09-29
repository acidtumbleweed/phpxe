<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\ArrayVariable;

/**
 * The core interface for any component registry. A component registry
 * maintains a list of components that are needed for an assembly to process.
 * Each component's ID is mapped to its type.
 */
interface IComponentRegistry
{
    /**
     * Returns the number of components referenced by this component registry.
     * @return int
     */
    function Count(): int;

    /**
     * The path in which exported components are exported to and imported from.
     * @return string
     */
    function ExportRoot(): string;

    /**
     * Pushes a new component type into the registry by using the metadata representing it.
     * @param ComponentMetaData $metadata
     * @return int
     */
    function PushComponentMetaData(ComponentMetaData $metadata): int;

    /**
     * Retrieves the component metadata for the component at the specified index or false if it
     * doesn't exist or an error occurred.
     * @param int $index
     * @return ComponentMetaData|false
     */
    function GetComponentMetaDataAtIndex(int $index): ComponentMetaData|false;

    /**
     * Primes a specific component in the collection if available.
     * @param int $index
     * @param IAssemblyImporter $importer
     * @param string $comRoot
     * @return bool
     */
    function PrimeComponentAtIndex(int $index, IAssemblyImporter $importer, string $comRoot): bool;

    /**
     * Retrieves the IComponent instance for the component at the specified index or false
     * if it doesn't exist or an error occurred.
     * @param int $index
     * @return IComponent|false
     */
    function GetComponentAtIndex(int $index): IComponent|false;

    /**
     * Retrieves the Assembly for the component at the specified index.
     * @param int $index
     * @return Assembly|array|false
     */
    function GetAssemblyAtIndex(int $index): Assembly|ArrayVariable|false;

    /**
     * Attempts to store the assembly for the component at the specified index.
     * @param int $index
     * @param Assembly $asm
     * @return bool
     */
    function EmbedAssemblyAtIndex(int $index, Assembly $asm): bool;

    /**
     * Attempts to initialize any component that isn't embedded so that they can be utilized.
     * @param IAssemblyContext $asm
     * @return bool
     */
    function Prime(IAssemblyContext $asm): bool;
}
