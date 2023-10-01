<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;

/**
 * The core interface for all Input Patterns, which provides Jetson users with the ability
 * to create their own input types.
 */
interface IInputPattern
{
    /**
     * Attempts to create an input with the provided handle.
     * @param IInputParser $inputParser
     * @param string $handle
     * @return IInput|false
     */
    function Create(IInputParser $inputParser, string $handle): IInput|false;
}
