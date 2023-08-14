<?php

namespace Acidtumbleweed\Jetson\Assembly\Input;

/**
 * Static inputs can provide data without needing access to the Input Context.
 */
interface IInputStatic extends IInput
{
    /**
     * Retrieves the static data for this input.
     * @return mixed
     */
    function GetStatic(): mixed;
}