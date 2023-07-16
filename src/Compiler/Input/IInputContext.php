<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;

/**
 * The primary interface for the input context, an object that provides critical modules
 * and data to the inputs consumed by a jetson instance.
 */
interface IInputContext
{
    /**
     * Returns a handle to this instance's current variable group on the stack.
     * @return IVariableGroup
     */
    function VariableGroup(): IVariableGroup;
}
