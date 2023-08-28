<?php

namespace Acidtumbleweed\Jetson\Assembly\Input;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * Dynamic inputs require a query into the Input Context to retrieve specific data
 * to represent it.
 */
interface IInputDynamic extends IInput
{
    /**
     * The handle represents the unique "thing" being requested by this dynamic input.
     * @return IVariable
     */
    function GetHandle(): IVariable;

    /**
     * Returns the value for this input (queried through the input context) or false if an error occurs.
     * @param IAssemblyContext $asm
     * @return IVariable|false
     */
    function GetValue(IAssemblyContext $asm): IVariable|false;
}