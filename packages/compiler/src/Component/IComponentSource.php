<?php

namespace Acidtumbleweed\Phpxe\Compiler\Component;

use Acidtumbleweed\Phpxe\Assembly\Component\ComponentMetaData;

/**
 * A component source represents a way for users to define how a component
 * provides its source markup. It could get pulled from a database, text file, your system
 * might use attributes on components to map to other various types etc.
 */
interface IComponentSource
{
    /**
     * Attempts to retrieve the source markup from the specified component.
     * @param ComponentMetaData $metaData The metadata for the component being retrieved from.
     * @return string|false
     */
    function GetSource(ComponentMetaData $metaData): string|false;
}
