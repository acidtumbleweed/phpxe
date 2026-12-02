<?php

namespace Acidtumbleweed\Phpxe\Parser\Input\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\NamedVariableInput;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Phpxe\Parser\Input\IInputParser;
use Acidtumbleweed\Phpxe\Parser\Input\IInputPattern;
use Acidtumbleweed\Phpxe\Parser\Variable\VariableGuesser;

/**
 * Allows the user to reference variables on the heap for the request. This is the most common way to present
 * data from the backend to the frontend.
 * Example usage:
 * <[VariableName]>
 *
 * You can also use variable groups to access nested variables by name:
 * <vars path="Nested.Variables">
 *  <[VariableName]>
 * </vars>
 */
final class NamedVariableInputPattern implements IInputPattern
{
    /**
     * @inheritDoc
     */
    function Create(IInputParser $inputParser, string|int $handle): IInput|false
    {
        $potential = VariableGuesser::Create($handle);

        if ($potential instanceof StringVariable || $potential instanceof IntVariable)
            return new NamedVariableInput($potential);

        return false;
    }
}
