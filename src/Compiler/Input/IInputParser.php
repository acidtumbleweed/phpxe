<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;

/**
 * The core interface for the InputParser, which lays out methods for determining
 * which input is provided via the name of a Html element. Inputs can be user-defined
 * where its pattern is determined by an open and close character.
 *  Ex: '[input name]' where the brackets represent the pattern for an input.
 */
interface IInputParser
{
    /**
     * Attempts to parse the given string into a valid input or false if an input
     * pattern isn't defined or an error occurred.
     * @param string $input
     * @return IInput|false
     */
    function Parse(string $input): IInput|false;

    /**
     * Attempts to register an input parser of the given type and name.
     * @param string $name
     * @param string $type
     * @return bool
     */
    function Register(string $name, string $type): bool;
}
