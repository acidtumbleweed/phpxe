<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a float.
 */
final class FloatVariable implements IVariable
{
    private ?float $value = null;

    public static function __set_state($arr)
    {
        $var = new FloatVariable();
        $var->value = $arr['value'];
        return $var;
    }

    /**
     * @inheritDoc
     */
    function HasValue(): bool
    {
        return $this->value != null;
    }

    /**
     * @inheritDoc
     */
    function GetValue(): ?float
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    function TrySet(string $input): bool
    {
        if (!is_numeric($input))
            return false;

        $this->value = floatval($input);
        return true;
    }

    public function __toString(): string
    {
        return $this->HasValue() ? strval($this->value) : 'null';
    }
}
