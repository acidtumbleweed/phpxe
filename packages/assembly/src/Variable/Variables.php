<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\BoolVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\FloatVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * Helpers for converting PHP values to variables and variables to output.
 */
final class Variables
{
    public static function From(mixed $value): IVariable
    {
        return match (true)
        {
            $value instanceof IVariable => $value,
            is_string($value), $value === null => new StringVariable($value),
            is_int($value) => new IntVariable($value),
            is_float($value) => new FloatVariable($value),
            is_bool($value) => new BoolVariable($value),
            is_array($value) => new ArrayVariable($value),
            $value instanceof \Stringable => new StringVariable((string)$value),
            default => throw new AssemblyException('Unsupported variable value of type ' . get_debug_type($value) . '.'),
        };
    }

    /** The HTML-safe output form of a variable. HtmlVariable is trusted and passed through as-is. */
    public static function Escape(IVariable $variable): string
    {
        if ($variable instanceof HtmlVariable)
            return (string)$variable;

        return htmlspecialchars((string)$variable, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
