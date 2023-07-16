<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Condition\IConditionHost;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Shared\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Shared\Stack\IProcessStack;

/**
 * The primary interface the assembly context, which provides information to its
 * instructions and process' so that they can function.
 */
interface IAssemblyContext
{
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
     * @return IConditionHost
     */
    function Conditions(): IConditionHost;

    /**
     * Returns a handle to this assembly's root variable group.
     * @return IVariableGroup
     */
    function Variables(): IVariableGroup;
}
