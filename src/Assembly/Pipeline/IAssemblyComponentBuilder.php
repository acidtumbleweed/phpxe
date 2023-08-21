<?php

namespace Acidtumbleweed\Jetson\Assembly\Pipeline;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Component\ComponentMetaData;
use Acidtumbleweed\Jetson\Assembly\Component\IComponent;

/**
 * The core interface for the Assembly Component Builder object, which is used to author individual components
 * into an Assembly Builder instance.
 */
interface IAssemblyComponentBuilder
{
    /**
     * Pushes the Component MetaData.
     * @param ComponentMetaData $componentMetaData
     * @return IAssemblyComponentBuilder
     */
    function PushMetaData(ComponentMetaData $componentMetaData): IAssemblyComponentBuilder;

    /**
     * Pushes the Component Instance.
     * @param IComponent $component
     * @return IAssemblyComponentBuilder
     */
    function PushInstance(IComponent $component): IAssemblyComponentBuilder;

    /**
     * Embeds the specified Assembly representing this Component.
     * @param Assembly $assembly
     * @return IAssemblyComponentBuilder
     */
    function EmbedAssembly(Assembly $assembly): IAssemblyComponentBuilder;

    /**
     * Completes the Build process for this component and returns back to the parent Assembly Builder.
     * @return IAssemblyBuilder
     */
    function Build(): IAssemblyBuilder;
}
