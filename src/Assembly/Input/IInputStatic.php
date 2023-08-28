<?php

namespace Acidtumbleweed\Jetson\Assembly\Input;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * Static inputs can provide data without needing access to the Input Context.
 */
interface IInputStatic extends IInput
{
    /**
     * Retrieves the static data for this input.
     * @return IVariable
     */
    function GetStatic(): IVariable;
}