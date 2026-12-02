<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * {name}, {name[key]}, {name[0][key]} and the optional form {name?}.
 *
 * The name is looked up from the innermost scope outwards (loop variables, then component attributes, then
 * globals). Each [key] indexes into an array, ArrayAccess or object property.
 */
final class VariableInput implements IInput
{
    use RestoresState;

    /**
     * @param array<string|int> $path     Keys to index with, in order.
     * @param bool              $optional {name?}: resolve to nothing instead of failing when undefined.
     */
    public function __construct(
        private string $name,
        private array $path = [],
        private bool $optional = false
    ) {}

    public function Name(): string { return $this->name; }

    /** @return array<string|int> */
    public function Path(): array { return $this->path; }

    public function IsOptional(): bool { return $this->optional; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $strict = $strict && !$this->optional;

        $variable = $ctx->LookupVariable($this->name);
        if ($variable === null)
            return $strict ? throw new AssemblyException("Undefined variable {{$this->name}}.") : null;

        if ($this->path === [])
            return $variable;

        $value = $variable->GetValue();
        foreach ($this->path as $depth => $key)
        {
            $value = Variables::Index($value, $key, $found);
            if (!$found)
            {
                if (!$strict)
                    return null;
                $where = $this->name . implode('', array_map(fn($k) => "[$k]", array_slice($this->path, 0, $depth + 1)));
                throw new AssemblyException("Undefined index {{$where}}.");
            }
        }

        return Variables::From($value);
    }
}
