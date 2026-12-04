<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\SpreadInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Phpxe\Compiler\CompileException;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

/**
 * {name}, {name[key][0]}, {name?}, and in an attribute list {...rest}, {...attributes} or {...map}.
 *
 * {...rest} is compiled as {...attributes}; CompileContext then excludes every variable name the template uses.
 */
final class VariableInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        if (str_starts_with($handle, '...'))
        {
            if ($position !== InputPosition::AttributeName)
                throw new CompileException("{{$handle}} spreads attributes, so it can only be used in an element's attribute list, e.g. <button {...rest}>");

            $name = substr($handle, 3);
            return new SpreadInput($name === 'rest' ? new VariableInput('attributes') : self::Variable($name));
        }

        return self::Variable($handle);
    }

    private static function Variable(string $handle): VariableInput
    {
        $optional = str_ends_with($handle, '?');
        if ($optional)
            $handle = substr($handle, 0, -1);

        $bracket = strpos($handle, '[');
        $name = $bracket === false ? $handle : substr($handle, 0, $bracket);
        // {name?[key]} reads like {name[key]?}: the whole thing is optional.
        if (str_ends_with($name, '?'))
        {
            $optional = true;
            $name = substr($name, 0, -1);
        }
        if ($bracket === false)
            return new VariableInput($name, [], $optional);

        preg_match_all('/\[([^\]]*)\]/', substr($handle, $bracket), $matches);
        $path = array_map(fn(string $key) => preg_match('/^-?\d+$/', $key = trim($key)) ? (int)$key : $key, $matches[1]);

        return new VariableInput($name, $path, $optional);
    }
}
