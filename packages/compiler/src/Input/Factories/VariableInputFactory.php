<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

/**
 * {name}, {name[key][0]}, {name?}
 */
final class VariableInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        $optional = str_ends_with($handle, '?');
        if ($optional)
            $handle = substr($handle, 0, -1);

        $bracket = strpos($handle, '[');
        if ($bracket === false)
            return new VariableInput($handle, [], $optional);

        preg_match_all('/\[([^\]]*)\]/', substr($handle, $bracket), $matches);
        $path = array_map(fn(string $key) => preg_match('/^-?\d+$/', $key = trim($key)) ? (int)$key : $key, $matches[1]);

        return new VariableInput(substr($handle, 0, $bracket), $path, $optional);
    }
}
