<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;

/**
 * An interface for components that provides access to its attributes as defined by the author.
 */
interface IComponentAttributes
{
    /**
     * Returns an array of attribute keys that are available for a given component.
     * @return array|bool
     */
    function AttributeKeys(): array|bool;

    /**
     * Checks to see if this component has an attribute with the specified name.
     * @param string $name
     * @return bool
     */
    function HasAttribute(string $name): bool;

    /**
     * Retrieves the value for the attribute with the specified name.
     * @param string $name
     * @return IInput
     */
    function GetAttribute(string $name): IInput;
}
