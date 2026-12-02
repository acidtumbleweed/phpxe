<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable;

/**
 * A named set of variables with nested groups, addressable with <vars path="a/b">.
 */
final class VariableGroup
{
    /** @var array<string|int, IVariable> */
    private array $variables = [];

    /** @var array<string|int, VariableGroup> */
    private array $groups = [];

    /** Sets a variable, converting plain PHP values with {@see Variables::From()}. */
    public function Set(string|int $name, mixed $value): self
    {
        $this->variables[$name] = Variables::From($value);
        return $this;
    }

    public function Has(string|int $name): bool
    {
        return isset($this->variables[$name]);
    }

    public function GetVariable(string|int $name): ?IVariable
    {
        return $this->variables[$name] ?? null;
    }

    public function Remove(string|int $name): void
    {
        unset($this->variables[$name]);
    }

    /** Returns the child group with this name, creating it if needed. */
    public function Group(string|int $name): VariableGroup
    {
        return $this->groups[$name] ??= new VariableGroup();
    }

    public function GetGroup(string|int $name): ?VariableGroup
    {
        return $this->groups[$name] ?? null;
    }
}
