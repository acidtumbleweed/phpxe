<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable;

/**
 * A set of named variables (one scope's worth).
 */
final class VariableGroup
{
    /** @var array<string, IVariable> */
    private array $variables = [];

    /** Sets a variable, converting plain PHP values with {@see Variables::From()}. */
    public function Set(string $name, mixed $value): self
    {
        $this->variables[$name] = Variables::From($value);
        return $this;
    }

    public function Has(string $name): bool
    {
        return isset($this->variables[$name]);
    }

    public function GetVariable(string $name): ?IVariable
    {
        return $this->variables[$name] ?? null;
    }

    public function Remove(string $name): void
    {
        unset($this->variables[$name]);
    }

    /** @return array<string, IVariable> */
    public function All(): array
    {
        return $this->variables;
    }

    /** @return string[] */
    public function Names(): array
    {
        return array_keys($this->variables);
    }
}
