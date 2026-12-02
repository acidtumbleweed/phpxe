<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;

/**
 * Turns a parsed input handle (the text between the delimiters) into a runtime input.
 * Register custom factories under a delimiter pair in the compiler configuration.
 */
interface IInputFactory
{
    function Create(string $handle, InputPosition $position): IInput;
}
