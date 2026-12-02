<?php

namespace Acidtumbleweed\Phpxe\Parser\Input;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;

/**
 * The core interface for all Input Patterns, which provides phpxe users with the ability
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
