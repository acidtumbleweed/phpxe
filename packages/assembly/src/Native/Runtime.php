<?php

namespace Acidtumbleweed\Phpxe\Assembly\Native;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\AttributeNameInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\TagNameInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ObjectVariable;

/**
 * Helpers called by natively compiled assemblies (generated PHP code). Each one mirrors the interpreter exactly:
 * the same escaping, truthiness, comparisons, indexing and error messages. Generated code inlines the common fast
 * paths (strings, ints, arrays) and only calls these for everything else.
 *
 * Values here are raw PHP values, except HtmlVariable, which stays an object so it is never escaped.
 *
 * @internal Used by generated code; the signatures may change between versions along with the generator.
 */
final class Runtime
{
    public const ESCAPE_FLAGS = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5;

    /** The raw form of a variable for generated code. */
    public static function Raw(IVariable $variable): mixed
    {
        return $variable instanceof HtmlVariable ? $variable : $variable->GetValue();
    }

    /**
     * @param array<string, IVariable> $variables
     * @return array<string, mixed>
     */
    public static function RawAll(array $variables): array
    {
        $raw = [];
        foreach ($variables as $name => $variable)
            $raw[$name] = $variable instanceof HtmlVariable ? $variable : $variable->GetValue();
        return $raw;
    }

    /** Builds from before native ABI 2: called when $v[$name] is null (the variable holds null, or is undefined). */
    public static function Var(array $v, string $name, bool $strict, ?string $at = null): mixed
    {
        if ($strict && !array_key_exists($name, $v))
            throw VariableInput::Undefined("variable {{$name}}", $at, $name);
        return null;
    }

    /** Called when neither $v[$name] nor $g[$name] has a value: either one holds null, or it is undefined. */
    public static function Undef(array $v, array $g, string $name, bool $strict, ?string $at = null): mixed
    {
        if ($strict && !array_key_exists($name, $v) && !array_key_exists($name, $g))
            throw VariableInput::Undefined("variable {{$name}}", $at, $name);
        return null;
    }

    /** {a[key]} slow path: ArrayAccess, objects, null values and undefined keys. */
    public static function Idx(mixed $value, string|int $key, string $path, bool $strict, ?string $at = null, ?string $full = null): mixed
    {
        $result = Variables::Index($value, $key, $found);
        if (!$found && $strict)
            throw VariableInput::Undefined("index {{$path}}", $at, $full ?? $path);
        return $result;
    }

    /** HTML-escaped output form (generated code inlines the string and int cases). */
    public static function E(mixed $value): string
    {
        return match (true)
        {
            is_string($value) => htmlspecialchars($value, self::ESCAPE_FLAGS, 'UTF-8'),
            is_int($value) => (string)$value,
            $value === null => '',
            $value instanceof HtmlVariable => (string)$value,
            default => Variables::Escape(Variables::From($value)),
        };
    }

    /** Raw (unescaped) string form, identical to IVariable::__toString(). */
    public static function S(mixed $value): string
    {
        return match (true)
        {
            is_string($value) => $value,
            is_int($value), is_float($value) => (string)$value,
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            default => (string)Variables::From($value),
        };
    }

    /** Truthiness, identical to IVariable::IsTruthy(). */
    public static function T(mixed $value): bool
    {
        return match (true)
        {
            $value === null => false,
            is_bool($value) => $value,
            is_string($value) => $value !== '',
            is_int($value), is_float($value) => (bool)$value,
            is_array($value) => $value !== [],
            $value instanceof IVariable => $value->IsTruthy(),
            $value instanceof \Countable => count($value) > 0,
            default => true,
        };
    }

    /** eq/gt/gte/lt/lte, identical to Condition (an undefined side is never a match). */
    public static function Cmp(mixed $a, mixed $b, string $operator): bool
    {
        if ($a === null || $b === null)
            return false;

        $a = $a instanceof IVariable ? $a->GetValue() : $a;
        $b = $b instanceof IVariable ? $b->GetValue() : $b;

        if (is_bool($a) || is_bool($b))
            $order = (bool)$a <=> (bool)$b;
        elseif (is_numeric($a) && is_numeric($b))
            $order = $a + 0 <=> $b + 0;
        else
            $order = strcmp(self::S($a), self::S($b));

        return match ($operator)
        {
            'eq' => $order === 0,
            'gt' => $order > 0,
            'gte' => $order >= 0,
            'lt' => $order < 0,
            'lte' => $order <= 0,
        };
    }

    /** The items of a <foreach>. */
    public static function Iter(mixed $value): array
    {
        if (is_array($value))
            return $value;
        if ($value === null)
            return [];
        if ($value instanceof \Traversable)
            return iterator_to_array($value, true);
        if ($value instanceof ArrayVariable || $value instanceof ObjectVariable)
            return self::Iter($value->GetValue());
        throw new AssemblyException('<foreach> can only loop over an array or Traversable, got ' . get_debug_type($value) . '.');
    }

    /** Several values joined into one, like ConcatInput. */
    public static function Cat(array $parts): mixed
    {
        foreach ($parts as $part)
            if ($part instanceof HtmlVariable)
                return new HtmlVariable(implode('', array_map([self::class, 'E'], $parts)));
        return implode('', array_map([self::class, 'S'], $parts));
    }

    /** {...map}, like SpreadInput. Returns escaped markup. */
    public static function Spread(mixed $map, array $exclusions, string $name, bool $strict, ?string $at = null): string
    {
        if ($map === null)
        {
            if ($name === 'attributes')
                throw new AssemblyException('{...rest} and {...attributes} can only be used inside a component template.');
            return $strict ? throw VariableInput::Undefined("variable {{$name}}", $at, $name) : '';
        }
        if (!is_iterable($map) && !is_object($map))
            throw new AssemblyException("{...$name} must be an array or object to spread as attributes.");

        $parts = [];
        foreach ($map as $key => $value)
        {
            if (!is_string($key) || $key === '' || in_array($key, $exclusions, true))
                continue;
            AttributeNameInput::Check($key);
            if ($value instanceof IVariable && !$value instanceof HtmlVariable)
                $value = $value->GetValue();
            if ($value === false || $value === null)
                continue;
            $parts[] = $value === true
                ? htmlspecialchars($key, ENT_QUOTES)
                : htmlspecialchars($key, ENT_QUOTES) . '="' . self::E($value) . '"';
        }
        return $parts === [] ? '' : ' ' . implode(' ', $parts);
    }

    /** class="..." merged with class:name toggles, like ClassListInput. Returns the raw class list. */
    public static function Cls(mixed $base, array $toggles): string
    {
        $classes = self::Classes(self::S($base));
        foreach ($toggles as $name => $on)
            if ($on && !in_array($name, explode(' ', $classes), true))
                $classes .= ($classes === '' ? '' : ' ') . $name;
        return $classes;
    }

    /** A class list tidied: one space between names, none at the ends, each name once ("box  box mt-4 " = "box mt-4"). */
    public static function Classes(string $classes): string
    {
        $names = preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_unique($names));
    }

    /** An element name from a variable: a plain tag name, or an error (see TagNameInput). */
    public static function Tag(mixed $value): string
    {
        return TagNameInput::Check(self::S($value));
    }

    /** An attribute name from a variable: no spaces, quotes, <, >, / or = (see AttributeNameInput; empty is allowed, for {name?}). */
    public static function AttrName(mixed $value): string
    {
        return AttributeNameInput::Check(self::S($value));
    }

    public static function Fail(string $message): never
    {
        throw new AssemblyException($message);
    }
}
