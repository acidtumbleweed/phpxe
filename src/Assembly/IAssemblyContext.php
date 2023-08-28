<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Collection\ICollectionRegistry;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Condition\IConditionMap;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Jetson\Assembly\Stack\IProcessStack;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;

/**
 * The primary interface the assembly context, which provides information to its
 * instructions and process' so that they can function.
 */
interface IAssemblyContext
{
    /**
     * Returns a handle to the assembly importer for this instance.
     * @return IAssemblyImporter
     */
    function Importer(): IAssemblyImporter;

    /**
     * Returns a handle to this assembly's stack.
     * @return IProcessStack
     */
    function Stack(): IProcessStack;

    /**
     * Returns a handle to this assembly's component registry.
     * @return IComponentRegistry
     */
    function Components(): IComponentRegistry;

    /**
     * Returns a handle to this assembly's condition host.
     * @return IConditionMap
     */
    function Conditions(): IConditionMap;

    /**
     * Returns a handle to this assembly's root variable group.
     * @return IVariableGroup
     */
    function Variables(): IVariableGroup;

    /**
     * Returns a handle to the assembly's collection registry.
     * @return ICollectionRegistry
     */
    function Collections(): ICollectionRegistry;
}
