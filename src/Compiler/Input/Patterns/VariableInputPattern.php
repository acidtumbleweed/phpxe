<?php

namespace Acidtumbleweed\Jetson\Compiler\Input\Patterns;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Jetson\Compiler\Input\IInputPattern;

/**
 * Allows the user to reference variables on the heap for the request. This is the most common way to present
 * data from the backend to the frontend.
 * Example usage: <[Variable]>]
 */
final class VariableInputPattern implements IInputPattern
{
    /**
     * @inheritDoc
     */
    function Create(string $handle): IInput|false
    {
        return new VariableInput($handle);
    }
}
