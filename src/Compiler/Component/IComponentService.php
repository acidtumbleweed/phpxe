<?php

namespace Acidtumbleweed\Jetson\Compiler\Component;

use Acidtumbleweed\Jetson\Assembly\Component\ComponentMetaData;

/**
 * The core interface of the Component Service, a global service
 * that should only be used at compile time. It contains a type mapping
 * for every potential type of component available to this configuration of
 * Jetson.
 */
interface IComponentService
{

    /**
     * Checks to see if the component with the specified name is registered to this service.
     * @param string $name
     * @return bool
     */
    function HasComponent(string $name): bool;

    /**
     * Attempts to retrieve the metadata for the component with the specified name or false
     * if a component hasn't been registered with that name.
     * @param string $name
     * @return ComponentMetaData|false
     */
    function GetComponentMetaData(string $name): ComponentMetaData|false;

    /**
     * Attempts to register metadata for a component, mapping a name to its metadata representing
     * the class and pattern used to process it.
     * @param string $name
     * @param string $class
     * @param string|false $pattern
     * @param bool $embed
     * @return bool
     */
    function RegisterComponentMetaData(string $name, string $class, string|false $pattern = false, bool $embed = false): bool;

    /**
     * Attempts to instantiate an IComponentSource of the provided type so that it may be used
     * to load component markup.
     * @param string $componentSourceClass
     * @return bool
     */
    function RegisterComponentSource(string $componentSourceClass): bool;

    /**
     * Attempts to retrieve the primary interface for retrieving component source markup.
     * @return IComponentSource
     */
    function GetComponentSource(): IComponentSource;

    /**
     * Attempts to retrieve the source markup for the component with the given name.
     * @param string $name
     * @return string|false
     */
    function GetComponentSourceMarkup(string $name): string|false;
}
