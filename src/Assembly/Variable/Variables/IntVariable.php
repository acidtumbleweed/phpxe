<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by an integer.
 */
final class IntVariable implements IVariable
{
    private ?int $value = null;

    public static function __set_state($arr)
    {
        $var = new IntVariable();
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
    function GetValue(): ?int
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

        $this->value = intval($input);
        return true;
    }

    public function __toString(): string
    {
        return $this->HasValue() ? strval($this->value) : 'null';
    }
}
