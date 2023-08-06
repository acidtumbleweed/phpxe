<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a boolean.
 */
final class BoolVariable implements IVariable
{
    public function __construct(
        private ?bool $value = null
    ) {}

    public static function __set_state($arr)
    {
        return new BoolVariable($arr['value']);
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
    function GetValue(): ?bool
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    function TrySet(string $input): bool
    {
        if (empty($input))
            $this->value = false;
        elseif (is_numeric($input))
            $this->value = floatval($input) != 0.0;
        else
            $this->value = strcmp('false', strtolower($input)) != 0;

        return true;
    }

    public function __toString(): string
    {
        return $this->HasValue() ? strval($this->value) : 'null';
    }
}
