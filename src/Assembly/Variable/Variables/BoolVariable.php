<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a boolean.
 */
final class BoolVariable implements IVariable
{
    public function __construct(
        private ?bool $value = null
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new BoolVariable($arr['value']);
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
    public function GetValue(): ?bool
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function TrySet(string $input): bool
    {
        if (empty($input))
            $this->value = false;
        elseif (is_numeric($input))
            $this->value = floatval($input) != 0.0;
        else
            $this->value = strcmp('false', strtolower($input)) != 0;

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
