<?php

namespace Acidtumbleweed\Jetson\Shared\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;

/**
 * The core interface of the Component Service, a global service
 * that should only be used at compile time. It contains a type mapping
 * for every potential type of component available to this configuration of
 * Jetson.
 */
interface IComponentService
{
    /**
     * Checks to see if the service has a component of the specified type.
     * @param string $name
     * @return bool
     */
    function HasType(string $name): bool;

    /**
     * Returns the full type name for the component of the given authored name.
     * Returns false if the component doesn't exist or an error occurred.
     * @param string $name
     * @return string|false
     */
    function GetType(string $name): string|false;

    /**
     * Attempts to register a component to this service.
     * @param string $name
     * @param string $type
     * @return bool
     */
    function Register(string $name, string $type): bool;

    /**
     * Checks to see if an assembly for the given component exists.
     * @param string $name
     * @return bool
     */
    function HasAssembly(string $name): bool;

    /**
     * Sets the assembly for a component of the given name.
     * @param string $name
     * @param Assembly $asm
     * @return bool
     */
    function SetAssembly(string $name, Assembly $asm): bool;

    /**
     * Returns the assembly for a component of the given name.
     * @param string $name
     * @return Assembly
     */
    function GetAssembly(string $name): Assembly;
}
