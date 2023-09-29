<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by an integer.
 */
final class IntVariable implements IVariable
{
    public function __construct(
        private ?int $value = null
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new IntVariable($arr['value']);
    }

    /**
     * @inheritDoc
     */
    public function HasValue(): bool
    {
        return $this->value != null;
    }

    /**
     * @inheritDoc
     */
    public function GetValue(): ?int
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function TrySet(string $input): bool
    {
        if (!is_numeric($input))
            return false;

        $this->value = intval($input);
        return true;
    }

    /**
     * Returns this variable's string form.
     * @return string
     */
    public function __toString(): string
    {
        return $this->HasValue() ? strval($this->value) : 'null';
    }

    /**
     * @inheritDoc
     */
    public function Compile(IAssemblyContext $asm): string
    {
        return $this->__toString();
    }
}
