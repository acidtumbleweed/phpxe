<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a string.
 */
final class StringVariable implements IVariable
{
    public function __construct(
        private ?string $value = null
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new StringVariable($arr['value']);
    }

    /**
     * @inheritDoc
     */
    public function HasValue(): bool
    {
        return !($this->value === null);
    }

    /**
     * @inheritDoc
     */
    public function GetValue(): ?string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function TrySet(string $input): bool
    {
        $this->value = $input;
        return true;
    }

    /**
     * Returns this variable's string form.
     * @return string
     */
    public function __toString(): string
    {
        return $this->HasValue() ? $this->value : 'null';
    }

    /**
     * @inheritDoc
     */
    public function Compile(IAssemblyContext $asm): string
    {
        return $this->value;
    }
}
