<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * Any object: a row from a query, a DTO, an iterator. Index into it with {name[property]} or loop over it if it is
 * iterable. It prints as text only if it is Stringable.
 */
final class ObjectVariable implements IVariable
{
    use RestoresState;

    public function __construct(
        private ?object $value = null
    ) {}

    public function HasValue(): bool { return $this->value !== null; }

    public function GetValue(): ?object { return $this->value; }

    public function IsTruthy(): bool
    {
        if ($this->value instanceof \Countable)
            return count($this->value) > 0;
        return $this->value !== null;
    }

    public function __toString(): string
    {
        return $this->value instanceof \Stringable ? (string)$this->value : '';
    }
}
