<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Scope\LoopItems;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\BoolVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\FloatVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ObjectVariable;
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
            is_object($value) => new ObjectVariable($value),
            default => throw new AssemblyException('Unsupported variable value of type ' . get_debug_type($value) . '.'),
        };
    }

    /**
     * Reads $key from an array, ArrayAccess or object property. $found reports whether the key exists.
     */
    public static function Index(mixed $value, string|int $key, ?bool &$found = null): mixed
    {
        $found = true;
        if (is_array($value) && array_key_exists($key, $value))
            return $value[$key];
        if ($value instanceof \ArrayAccess && $value->offsetExists($key))
            return $value[$key];
        if (is_object($value) && !$value instanceof \ArrayAccess && is_string($key) && (isset($value->$key) || property_exists($value, $key)))
            return $value->$key;
        $found = false;
        return null;
    }

    /**
     * The items a <foreach> iterates: an array, any Traversable (as an array, or {@see LoopItems} when its keys don't
     * fit one), or nothing (null) for anything else.
     */
    public static function Iterable(IVariable $variable): array|LoopItems|null
    {
        $value = $variable->GetValue();
        if (is_array($value))
            return $value;
        if ($value instanceof \Traversable)
            return LoopItems::From($value);
        return null;
    }

    /** Loose, template-friendly comparison: numbers compare numerically, everything else as strings. */
    public static function Compare(IVariable $left, IVariable $right): int
    {
        $a = $left->GetValue();
        $b = $right->GetValue();
        if (is_bool($a) || is_bool($b))
            return (bool)$a <=> (bool)$b;
        if (is_numeric($a) && is_numeric($b))
            return $a + 0 <=> $b + 0;
        return strcmp((string)$left, (string)$right);
    }

    /** The HTML-safe output form of a variable. HtmlVariable is trusted and passed through as-is. */
    public static function Escape(IVariable $variable): string
    {
        if ($variable instanceof HtmlVariable)
            return (string)$variable;

        return htmlspecialchars((string)$variable, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
