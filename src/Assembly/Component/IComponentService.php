<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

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
}
