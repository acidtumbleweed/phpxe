<?php

namespace Acidtumbleweed\Jetson\Compiler\Input\Patterns;

use Acidtumbleweed\Jetson\Compiler\Input\IInputPattern;
use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\Inputs\VariableInput;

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
