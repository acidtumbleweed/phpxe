<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a string.
 */
final class StringVariable implements IVariable
{
    private ?string $value = null;

    public static function __set_state($arr)
    {
        $var = new StringVariable();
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
    function GetValue(): ?string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    function TrySet(string $input): bool
    {
        $this->value = $input;
        return true;
    }

    public function __toString(): string
    {
        return $this->HasValue() ? $this->value : 'null';
    }
}
